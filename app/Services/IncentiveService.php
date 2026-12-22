<?php

namespace App\Services;

use App\Enums\CatalogItemType;
use App\Models\Bill;
use App\Models\BillLineItem;
use App\Models\IncentiveSetting;
use App\Models\IncentiveSlab;
use App\Models\StaffIncentive;
use App\Models\StaffProfile;
use App\Repositories\Contracts\BillLineItemRepositoryInterface;
use App\Repositories\Contracts\IncentiveSettingRepositoryInterface;
use App\Repositories\Contracts\IncentiveSlabRepositoryInterface;
use App\Repositories\Contracts\StaffIncentiveRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Repositories\Contracts\StaffTargetRepositoryInterface;
use Database\Seeders\IncentiveDefaultsSeeder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IncentiveService
{
    public function __construct(
        private IncentiveSettingRepositoryInterface $settingRepository,
        private IncentiveSlabRepositoryInterface $slabRepository,
        private StaffTargetRepositoryInterface $targetRepository,
        private BillLineItemRepositoryInterface $billLineItemRepository,
        private StaffIncentiveRepositoryInterface $staffIncentiveRepository,
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private TenantContext $tenantContext,
    ) {}

    public function getSettings(): IncentiveSetting
    {
        $setting = $this->settingRepository->findForTenant();

        if ($setting) {
            return $setting;
        }

        return DB::transaction(function (): IncentiveSetting {
            $tenantId = $this->tenantContext->get()->id;

            foreach (IncentiveDefaultsSeeder::DefaultSlabs as $slab) {
                $this->slabRepository->create([
                    'tenant_id' => $tenantId,
                    'min_achievement_percent' => $slab['min'],
                    'incentive_percent' => $slab['incentive'],
                ]);
            }

            return $this->settingRepository->create([
                'tenant_id' => $tenantId,
                'servicing_share_percent' => 70,
                'referring_share_percent' => 30,
                'product_incentive_percent' => 4,
            ]);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateSettings(array $data): IncentiveSetting
    {
        return $this->settingRepository->update($this->getSettings(), $data);
    }

    /** @return EloquentCollection<int, IncentiveSlab> */
    public function getSlabs(): EloquentCollection
    {
        $this->getSettings();

        return $this->slabRepository->getAllAscending();
    }

    /** @param array<string, mixed> $data */
    public function createSlab(array $data): IncentiveSlab
    {
        return $this->slabRepository->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateSlab(IncentiveSlab $slab, array $data): IncentiveSlab
    {
        return $this->slabRepository->update($slab, $data);
    }

    public function deleteSlab(IncentiveSlab $slab): bool
    {
        return $this->slabRepository->delete($slab);
    }

    /** @return Collection<int, string> */
    public function targetsForMonth(Carbon $month, CatalogItemType $type = CatalogItemType::Service): Collection
    {
        return $this->targetRepository->getForMonth($month, $type)
            ->mapWithKeys(fn ($target) => [$target->staff_profile_id => (string) $target->target_amount]);
    }

    /** @param array<int, ?string> $targets target amount, or null to clear, keyed by staff profile id */
    public function setTargets(Carbon $month, array $targets, CatalogItemType $type = CatalogItemType::Service): void
    {
        $tenantId = $this->tenantContext->get()->id;

        DB::transaction(function () use ($month, $targets, $tenantId, $type): void {
            foreach ($targets as $staffProfileId => $amount) {
                if ($amount === null || $amount === '') {
                    $this->targetRepository->deleteFor($staffProfileId, $month, $type);

                    continue;
                }

                $this->targetRepository->upsert($tenantId, $staffProfileId, $month, $type, (string) $amount);
            }
        });
    }

    /** Copies targets into the destination month, never overwriting a target already set there. */
    public function copyTargets(Carbon $fromMonth, Carbon $toMonth, CatalogItemType $type = CatalogItemType::Service): int
    {
        $existing = $this->targetsForMonth($toMonth, $type);
        $tenantId = $this->tenantContext->get()->id;
        $copied = 0;

        foreach ($this->targetsForMonth($fromMonth, $type) as $staffProfileId => $amount) {
            if ($existing->has($staffProfileId)) {
                continue;
            }

            $this->targetRepository->upsert($tenantId, $staffProfileId, $toMonth, $type, $amount);
            $copied++;
        }

        return $copied;
    }

    /**
     * A refund reduces every line of the bill in proportion to the share of
     * the bill total that was refunded, since refunds are not tied to lines.
     */
    private function afterRefund(string $basis, ?Bill $bill): string
    {
        if ($bill === null || bccomp((string) $bill->amount_refunded, '0', 2) <= 0 || bccomp((string) $bill->total, '0', 2) <= 0) {
            return $basis;
        }

        $retainedShare = bcdiv(bcsub((string) $bill->total, (string) $bill->amount_refunded, 6), (string) $bill->total, 6);

        if (bccomp($retainedShare, '0', 6) < 0) {
            return '0.00';
        }

        return bcmul($basis, $retainedShare, 2);
    }

    /**
     * Splits the GST-inclusive, post-discount value of a line between the
     * servicing staff and the referrer. The servicing share is the remainder
     * so the two credits always add up to the line value exactly.
     *
     * @return array{
     *     basis: string,
     *     servicingAmount: string,
     *     servicingPercent: string,
     *     referrerAmount: ?string,
     *     referringPercent: ?string,
     * }
     */
    public function splitLine(BillLineItem $lineItem, IncentiveSetting $setting, ?Bill $bill = null): array
    {
        $bill ??= $lineItem->relationLoaded('bill') ? $lineItem->bill : null;
        $basis = $this->afterRefund($lineItem->targetValue(), $bill);
        $hasDistinctReferrer = $lineItem->referred_by_staff_profile_id !== null
            && $lineItem->referred_by_staff_profile_id !== $lineItem->staff_profile_id;

        if (! $hasDistinctReferrer) {
            return [
                'basis' => $basis,
                'servicingAmount' => $basis,
                'servicingPercent' => '100.00',
                'referrerAmount' => null,
                'referringPercent' => null,
            ];
        }

        $referringPercent = (string) $setting->referring_share_percent;
        $referrerAmount = bcmul($basis, bcdiv($referringPercent, '100', 4), 2);

        return [
            'basis' => $basis,
            'servicingAmount' => bcsub($basis, $referrerAmount, 2),
            'servicingPercent' => (string) $setting->servicing_share_percent,
            'referrerAmount' => $referrerAmount,
            'referringPercent' => $referringPercent,
        ];
    }

    /**
     * @return Collection<int, array{
     *     lineItem: BillLineItem,
     *     basis: string,
     *     servicingAmount: string,
     *     servicingPercent: string,
     *     referrerAmount: ?string,
     *     referringPercent: ?string,
     * }>
     */
    public function splitForBill(Bill $bill): Collection
    {
        $setting = $this->getSettings();

        return $bill->lineItems->map(fn (BillLineItem $lineItem) => [
            'lineItem' => $lineItem,
            ...$this->splitLine($lineItem, $setting, $bill),
        ]);
    }

    /**
     * Progress of every active staff member for the month, keyed by staff profile id.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function progressForAll(Carbon $month, CatalogItemType $type = CatalogItemType::Service): Collection
    {
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $setting = $this->getSettings();
        $slabs = $this->slabRepository->getAllAscending();
        $targets = $this->targetsForMonth($month, $type);
        $credits = $this->creditsByStaff($this->billLineItemRepository->getPaidBetween($from, $to, $type), $setting);
        $bonuses = $this->staffIncentiveRepository->getBetweenDates($from, $to)
            ->groupBy('staff_profile_id')
            ->map(fn (Collection $group) => $group->reduce(
                fn (string $carry, StaffIncentive $bonus) => bcadd($carry, (string) $bonus->amount, 2),
                '0.00'
            ));

        return $this->staffProfileRepository->getActive()->mapWithKeys(function (StaffProfile $staff) use ($targets, $credits, $bonuses, $slabs, $type, $setting): array {
            $credit = $credits->get($staff->id, ['servicing' => '0.00', 'referral' => '0.00', 'count' => 0]);

            return [$staff->id => $this->buildProgress(
                $staff,
                $targets->get($staff->id),
                $credit,
                (string) $bonuses->get($staff->id, '0.00'),
                $slabs,
                $type,
                (string) $setting->product_incentive_percent,
            )];
        });
    }

    /**
     * The bill lines that make up one staff member's credit for the month.
     *
     * @return Collection<int, array{
     *     lineItem: BillLineItem,
     *     bill: Bill,
     *     role: string,
     *     otherStaff: ?StaffProfile,
     *     basis: string,
     *     credit: string,
     *     percent: string,
     * }>
     */
    public function creditLinesFor(StaffProfile $staff, Carbon $month, CatalogItemType $type = CatalogItemType::Service): Collection
    {
        $setting = $this->getSettings();
        $lineItems = $this->billLineItemRepository->getPaidBetween($month->copy()->startOfMonth(), $month->copy()->endOfMonth(), $type);
        $rows = collect();

        foreach ($lineItems as $lineItem) {
            if ($lineItem->staff_profile_id === null) {
                continue;
            }

            $split = $this->splitLine($lineItem, $setting);

            if ($lineItem->staff_profile_id === $staff->id) {
                $rows->push([
                    'lineItem' => $lineItem,
                    'bill' => $lineItem->bill,
                    'role' => 'servicing',
                    'otherStaff' => $split['referrerAmount'] === null ? null : $lineItem->referredByStaffProfile,
                    'basis' => $split['basis'],
                    'credit' => $split['servicingAmount'],
                    'percent' => $split['servicingPercent'],
                ]);

                continue;
            }

            if ($split['referrerAmount'] !== null && $lineItem->referred_by_staff_profile_id === $staff->id) {
                $rows->push([
                    'lineItem' => $lineItem,
                    'bill' => $lineItem->bill,
                    'role' => 'referral',
                    'otherStaff' => $lineItem->staffProfile,
                    'basis' => $split['basis'],
                    'credit' => $split['referrerAmount'],
                    'percent' => (string) $split['referringPercent'],
                ]);
            }
        }

        return $rows->sortBy(fn (array $row) => $row['bill']->created_at)->values();
    }

    /**
     * @param  EloquentCollection<int, BillLineItem>  $lineItems
     * @return Collection<int, array{servicing: string, referral: string, count: int}>
     */
    private function creditsByStaff(EloquentCollection $lineItems, IncentiveSetting $setting): Collection
    {
        $blank = ['servicing' => '0.00', 'referral' => '0.00', 'count' => 0];
        $credits = collect();

        foreach ($lineItems as $lineItem) {
            if ($lineItem->staff_profile_id === null) {
                continue;
            }

            $split = $this->splitLine($lineItem, $setting);

            $servicer = $credits->get($lineItem->staff_profile_id, $blank);
            $servicer['servicing'] = bcadd($servicer['servicing'], $split['servicingAmount'], 2);
            $servicer['count']++;
            $credits->put($lineItem->staff_profile_id, $servicer);

            if ($split['referrerAmount'] === null) {
                continue;
            }

            $referrer = $credits->get($lineItem->referred_by_staff_profile_id, $blank);
            $referrer['referral'] = bcadd($referrer['referral'], $split['referrerAmount'], 2);
            $credits->put($lineItem->referred_by_staff_profile_id, $referrer);
        }

        return $credits;
    }

    /**
     * @param  array{servicing: string, referral: string, count: int}  $credit
     * @param  EloquentCollection<int, IncentiveSlab>  $slabs
     * @return array<string, mixed>
     */
    private function buildProgress(StaffProfile $staff, ?string $target, array $credit, string $bonus, EloquentCollection $slabs, CatalogItemType $type = CatalogItemType::Service, string $productIncentivePercent = '0'): array
    {
        $achieved = bcadd($credit['servicing'], $credit['referral'], 2);
        $hasTarget = $target !== null && bccomp($target, '0', 2) > 0;
        $achievementPercent = $hasTarget ? bcdiv(bcmul($achieved, '100', 4), $target, 2) : null;

        $slab = null;
        $nextSlab = null;
        $amountToNextSlab = null;
        $incentive = '0.00';

        if ($type === CatalogItemType::Product) {
            $incentive = bcmul($achieved, bcdiv($productIncentivePercent, '100', 4), 2);
        }

        if ($hasTarget && $type === CatalogItemType::Service) {
            $slab = $slabs->last(fn (IncentiveSlab $candidate) => bccomp((string) $candidate->min_achievement_percent, $achievementPercent, 2) <= 0);
            $nextSlab = $slabs->first(fn (IncentiveSlab $candidate) => bccomp((string) $candidate->min_achievement_percent, $achievementPercent, 2) > 0);

            if ($slab) {
                $incentive = bcmul($achieved, bcdiv((string) $slab->incentive_percent, '100', 4), 2);
            }

            if ($nextSlab) {
                $amountToNextSlab = bcsub(bcdiv(bcmul($target, (string) $nextSlab->min_achievement_percent, 4), '100', 2), $achieved, 2);
            }
        }

        return [
            'staff' => $staff,
            'target' => $target,
            'servicingCredit' => $credit['servicing'],
            'referralCredit' => $credit['referral'],
            'achieved' => $achieved,
            'achievementPercent' => $achievementPercent,
            'slab' => $slab,
            'incentive' => $incentive,
            'nextSlab' => $nextSlab,
            'amountToNextSlab' => $amountToNextSlab,
            'bonus' => $bonus,
            'totalEarned' => bcadd($incentive, $bonus, 2),
            'lineItemCount' => $credit['count'],
        ];
    }
}
