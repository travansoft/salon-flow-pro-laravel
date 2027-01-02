<?php

namespace App\Services;

use App\Actions\NormalizePhone;
use App\Models\Bill;
use App\Models\Client;
use App\Models\Service;
use App\Rules\StaffEligibleForItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QuickBillService
{
    public const WalkInClientName = 'Walk-in customer';

    public function __construct(
        private BillingService $billingService,
        private TenantContext $tenantContext,
    ) {}

    public function findServiceByCode(string $code): ?Service
    {
        return Service::query()->active()->withCode($code)->first();
    }

    public function findClientByPhone(string $phone): ?Client
    {
        $normalized = app(NormalizePhone::class)->handle($phone);

        if ($normalized === '') {
            return null;
        }

        return Client::query()->where('phone', $normalized)->first();
    }

    public function walkInClient(): Client
    {
        $tenant = $this->tenantContext->get();

        return Client::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => self::WalkInClientName, 'phone' => ''],
        );
    }

    /**
     * Resolves the client for a bill from either a selected client id, freeform
     * name/phone/GSTIN details typed for a new client, or nothing at all.
     *
     * @param  array{client_id?: int|null, name?: string|null, phone?: string|null, gst_number?: string|null}  $details
     */
    public function resolveClient(array $details): Client
    {
        if (! empty($details['client_id'])) {
            return Client::query()->findOrFail($details['client_id']);
        }

        $name = trim((string) ($details['name'] ?? ''));
        $phone = app(NormalizePhone::class)->handle((string) ($details['phone'] ?? ''));
        $gstNumber = trim((string) ($details['gst_number'] ?? ''));

        if ($name === '' && $phone === '' && $gstNumber === '') {
            return $this->walkInClient();
        }

        $tenant = $this->tenantContext->get();

        if ($phone !== '') {
            $existing = Client::query()->where('tenant_id', $tenant->id)->where('phone', $phone)->first();

            if ($existing) {
                return $existing;
            }
        }

        return Client::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $name !== '' ? $name : self::WalkInClientName,
            'phone' => $phone,
            'gst_number' => $gstNumber !== '' ? $gstNumber : null,
        ]);
    }

    /**
     * Creates a bill from resolved line items and settles it in full with a single payment.
     *
     * @param  array<int, array{service_id: int, staff_profile_id?: int|null, components?: array<int, array{service_id: int, staff_profile_id: int|null}>, quantity?: int, description?: string, unit_price?: float}>  $items
     * @param  array{client_id?: int|null, name?: string|null, phone?: string|null, gst_number?: string|null}  $clientDetails
     */
    public function createAndSettle(array $items, array $clientDetails, string $paymentMethod, int $staffUserId, float $discountPercent = 0, ?float $discountAmount = null, ?string $notes = null): Bill
    {
        $bill = $this->create($items, $clientDetails, $staffUserId, $discountPercent, $discountAmount, $notes);

        return $this->billingService->recordPayments($bill, [
            ['method' => $paymentMethod, 'amount' => (float) $bill->total],
        ], $staffUserId);
    }

    /**
     * Creates an unpaid bill from resolved line items, then records any given
     * payments (which may split across methods or leave a balance due).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{client_id?: int|null, name?: string|null, phone?: string|null, gst_number?: string|null}  $clientDetails
     * @param  array<int, array{method: string, amount: float}>  $payments
     */
    public function createWithPayments(array $items, array $clientDetails, array $payments, int $staffUserId, float $discountPercent = 0, ?float $discountAmount = null, ?string $notes = null): Bill
    {
        return DB::transaction(function () use ($items, $clientDetails, $payments, $staffUserId, $discountPercent, $discountAmount, $notes): Bill {
            $bill = $this->create($items, $clientDetails, $staffUserId, $discountPercent, $discountAmount, $notes);

            if ($payments === []) {
                return $bill;
            }

            return $this->billingService->recordPaymentsWithinBalance($bill, $payments, $staffUserId);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{client_id?: int|null, name?: string|null, phone?: string|null, gst_number?: string|null}  $clientDetails
     */
    public function create(array $items, array $clientDetails, int $staffUserId, float $discountPercent = 0, ?float $discountAmount = null, ?string $notes = null): Bill
    {
        if ($items === []) {
            throw new InvalidArgumentException('At least one line item is required.');
        }

        $lineItems = $this->buildLineItems($items);

        $client = $this->resolveClient($clientDetails);

        return $this->billingService->createManualBill($client->id, $staffUserId, $lineItems, $discountPercent, discountAmount: $discountAmount, notes: $notes);
    }

    /**
     * The totals a bill would have if saved now, without creating anything.
     * Staff may still be unpicked. A bill date marks a backdated bill, whose
     * lines keep the GST rate the form sends.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{client_id?: int|null, phone?: string|null, gst_number?: string|null}  $clientDetails
     * @return array<string, mixed>
     */
    public function preview(array $items, array $clientDetails, float $discountPercent = 0, ?float $discountAmount = null, ?CarbonInterface $billDate = null): array
    {
        $client = empty($clientDetails['client_id'])
            ? $this->findClientByPhone((string) ($clientDetails['phone'] ?? ''))
            : Client::query()->find($clientDetails['client_id']);

        return $this->billingService->calculate(
            $this->buildLineItems($items, requireStaff: false, backdated: $billDate !== null),
            $client?->id,
            $client ? $client->gst_number : ($clientDetails['gst_number'] ?? null),
            $discountPercent,
            $discountAmount,
            $billDate,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function buildLineItems(array $items, bool $requireStaff = true, bool $backdated = false): array
    {
        $tenant = $this->tenantContext->get();
        $lineItems = [];

        foreach ($items as $item) {
            $staffProfileId = $item['staff_profile_id'] ?? null;
            $referredByStaffProfileId = $item['referred_by_staff_profile_id'] ?? null;
            $service = empty($item['service_id']) ? null : Service::query()->active()->find($item['service_id']);

            if (! empty($item['service_id']) && ! $service) {
                throw new InvalidArgumentException('One of the selected services is no longer available.');
            }

            if ($service?->is_combo) {
                $lineItems[] = [
                    'service_id' => $service->id,
                    'components' => $item['components'] ?? [],
                    'referred_by_staff_profile_id' => $referredByStaffProfileId,
                    'unit_price' => $item['unit_price'] ?? null,
                    'require_staff' => $requireStaff,
                ];

                continue;
            }

            if (! $staffProfileId && $requireStaff) {
                throw new InvalidArgumentException('Staff is required for every line.');
            }

            if ($service && $staffProfileId && ! StaffEligibleForItem::permits($service, (int) $staffProfileId)) {
                throw new InvalidArgumentException("The selected staff member is not eligible to perform \"{$service->name}\".");
            }

            $rate = $backdated
                ? ($item['tax_rate'] ?? $tenant->default_gst_rate)
                : ($service?->tax_rate ?? $tenant->default_gst_rate);

            $lineItems[] = [
                'service_id' => $service?->id,
                'staff_profile_id' => $staffProfileId,
                'referred_by_staff_profile_id' => $referredByStaffProfileId,
                'description' => $service?->name ?? $item['description'] ?? 'Manual item',
                'quantity' => $item['quantity'] ?? 1,
                'unit_price' => (float) ($item['unit_price'] ?? $service?->price ?? 0),
                'tax_rate' => (float) $rate,
            ];
        }

        return $lineItems;
    }
}
