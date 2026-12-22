<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use App\Repositories\Contracts\ClientMembershipRepositoryInterface;
use App\Repositories\Contracts\MembershipPlanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MembershipService
{
    public const DefaultExpiryAlertDays = 7;

    public function __construct(
        private MembershipPlanRepositoryInterface $planRepository,
        private ClientMembershipRepositoryInterface $membershipRepository,
        private BillingService $billingService,
        private TenantContext $tenantContext,
    ) {}

    /** @return Collection<int, MembershipPlan> */
    public function plans(): Collection
    {
        return $this->planRepository->getAll();
    }

    /** @param array<string, mixed> $data */
    public function createPlan(array $data): MembershipPlan
    {
        return $this->planRepository->create([
            ...$data,
            'tenant_id' => $this->tenantContext->get()->id,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function updatePlan(MembershipPlan $plan, array $data): MembershipPlan
    {
        return $this->planRepository->update($plan, $data);
    }

    public function deletePlan(MembershipPlan $plan): bool
    {
        return $this->planRepository->delete($plan);
    }

    /** @return Collection<int, ClientMembership> */
    public function memberships(): Collection
    {
        return $this->membershipRepository->getAll();
    }

    /** @return Collection<int, ClientMembership> */
    public function membershipsFor(Client $client): Collection
    {
        return $this->membershipRepository->getForClient($client->id);
    }

    public function status(ClientMembership $membership): string
    {
        $today = now()->toDateString();

        if ($membership->ends_on->toDateString() < $today) {
            return 'expired';
        }

        return $membership->starts_on->toDateString() > $today ? 'upcoming' : 'active';
    }

    public function activeFor(int $clientId, ?string $date = null): ?ClientMembership
    {
        return $this->membershipRepository->findActiveForClient($clientId, $date ?? now()->toDateString());
    }

    /**
     * @param  array<int, int>  $clientIds
     * @return \Illuminate\Support\Collection<int, ClientMembership> keyed by client id
     */
    public function activeForMany(array $clientIds): \Illuminate\Support\Collection
    {
        if ($clientIds === []) {
            return collect();
        }

        return $this->membershipRepository->getActiveForClients($clientIds, now()->toDateString())->unique('client_id')->keyBy('client_id');
    }

    /** @return array{active: bool, plan_name: string, discount_percent: float, applies_to_products: bool, stackable: bool, ends_on: string}|null */
    public function summaryFor(?ClientMembership $membership): ?array
    {
        if ($membership === null) {
            return null;
        }

        return [
            'active' => true,
            'plan_name' => $membership->plan->name,
            'discount_percent' => (float) $membership->plan->discount_percent,
            'applies_to_products' => (bool) $membership->plan->applies_to_products,
            'stackable' => (bool) $membership->plan->stackable,
            'ends_on' => $membership->ends_on->toDateString(),
        ];
    }

    /** @return Collection<int, ClientMembership> */
    public function expiring(?int $days = null): Collection
    {
        $days ??= $this->expiryAlertDays();

        return $this->membershipRepository->getExpiringBetween(now()->toDateString(), now()->addDays($days)->toDateString());
    }

    public function expiryAlertDays(): int
    {
        return (int) ($this->tenantContext->get()->membership_expiry_alert_days ?: self::DefaultExpiryAlertDays);
    }

    /**
     * Assigns a plan to a client. Renewing while a membership is still running
     * starts the new term the day after the current one ends. When a payment
     * method and staff member are given, the fee is billed and settled in full;
     * otherwise an existing bill may be linked.
     */
    public function assign(Client $client, MembershipPlan $plan, int $assignedBy, ?string $startsOn = null, ?int $billId = null, ?string $paymentMethod = null, ?int $staffProfileId = null): ClientMembership
    {
        if (! $plan->active) {
            throw new InvalidArgumentException('This membership plan is not active.');
        }

        $start = $startsOn !== null ? Carbon::parse($startsOn) : $this->defaultStart($client);

        return DB::transaction(function () use ($client, $plan, $assignedBy, $start, $billId, $paymentMethod, $staffProfileId): ClientMembership {
            if ($paymentMethod !== null && bccomp((string) $plan->fee, '0', 2) > 0) {
                $billId = $this->billFee($client, $plan, $assignedBy, $paymentMethod, $staffProfileId)->id;
            }

            return $this->membershipRepository->create([
                'tenant_id' => $this->tenantContext->get()->id,
                'client_id' => $client->id,
                'membership_plan_id' => $plan->id,
                'starts_on' => $start->toDateString(),
                'ends_on' => $start->copy()->addYears($plan->duration_years)->subDay()->toDateString(),
                'fee_paid' => $plan->fee,
                'bill_id' => $billId,
            ]);
        });
    }

    private function defaultStart(Client $client): Carbon
    {
        $latestEnd = $this->membershipRepository->latestEndDateForClient($client->id);

        if ($latestEnd !== null && $latestEnd >= now()->toDateString()) {
            return Carbon::parse($latestEnd)->addDay();
        }

        return now()->startOfDay();
    }

    private function billFee(Client $client, MembershipPlan $plan, int $assignedBy, string $paymentMethod, ?int $staffProfileId): Bill
    {
        if ($staffProfileId === null) {
            throw new InvalidArgumentException('Staff is required for every line.');
        }

        $bill = $this->billingService->createManualBill($client->id, $assignedBy, [[
            'description' => "Membership - {$plan->name}",
            'quantity' => 1,
            'unit_price' => (float) $plan->fee,
            'staff_profile_id' => $staffProfileId,
            'skip_membership_discount' => true,
        ]]);

        return $this->billingService->recordPayments($bill, [['method' => $paymentMethod, 'amount' => (float) $bill->total]], $assignedBy);
    }
}
