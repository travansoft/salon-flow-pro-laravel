<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Incentive\IncentiveMonthRequest;
use App\Models\IncentiveSlab;
use App\Models\StaffProfile;
use App\Services\IncentiveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class IncentiveProgressController extends Controller
{
    public function __construct(private IncentiveService $incentiveService) {}

    public function index(IncentiveMonthRequest $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->can('incentives.view'), 403);

        $month = $request->month();
        $type = $request->type();
        $progress = $this->incentiveService->progressForAll($month, $type);

        if (! $user->can('incentives.create') && ! $user->can('incentives.edit')) {
            $ownStaffProfile = $user->staffProfile;

            abort_unless($ownStaffProfile !== null, 403);

            $progress = $progress->only([$ownStaffProfile->id]);
        }

        $settings = $this->incentiveService->getSettings();

        return response()->json([
            'month' => $month->format('Y-m'),
            'type' => $type->value,
            'data' => $progress->map(fn (array $row): array => $this->progressRow($row))->values(),
            'totals' => [
                'incentive' => (float) $progress->reduce(fn (string $carry, array $row) => bcadd($carry, $row['incentive'], 2), '0.00'),
                'bonus' => (float) $progress->reduce(fn (string $carry, array $row) => bcadd($carry, $row['bonus'], 2), '0.00'),
                'total_earned' => (float) $progress->reduce(fn (string $carry, array $row) => bcadd($carry, $row['totalEarned'], 2), '0.00'),
            ],
            'slabs' => $this->incentiveService->getSlabs()->map(fn (IncentiveSlab $slab): array => $this->slabRow($slab))->values(),
            'settings' => [
                'servicing_share_percent' => (float) $settings->servicing_share_percent,
                'referring_share_percent' => (float) $settings->referring_share_percent,
                'product_incentive_percent' => (float) $settings->product_incentive_percent,
            ],
        ]);
    }

    public function show(IncentiveMonthRequest $request, string $subdomain, StaffProfile $staffProfile): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->can('incentives.view'), 403);

        $canSeeEveryone = $user->can('incentives.create') || $user->can('incentives.edit');

        abort_unless($canSeeEveryone || $user->staffProfile?->id === $staffProfile->id, 403);

        $month = $request->month();
        $type = $request->type();
        $progress = $this->incentiveService->progressForAll($month, $type)->get($staffProfile->id);

        return response()->json([
            'month' => $month->format('Y-m'),
            'type' => $type->value,
            'progress' => $progress === null ? null : $this->progressRow($progress),
            'credit_lines' => $this->creditLines($this->incentiveService->creditLinesFor($staffProfile, $month, $type)),
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function progressRow(array $row): array
    {
        return [
            'staff' => ['id' => $row['staff']->id, 'name' => $row['staff']->name],
            'target' => $row['target'] === null ? null : (float) $row['target'],
            'servicing_credit' => (float) $row['servicingCredit'],
            'referral_credit' => (float) $row['referralCredit'],
            'achieved' => (float) $row['achieved'],
            'achievement_percent' => $row['achievementPercent'] === null ? null : (float) $row['achievementPercent'],
            'slab' => $row['slab'] ? $this->slabRow($row['slab']) : null,
            'next_slab' => $row['nextSlab'] ? $this->slabRow($row['nextSlab']) : null,
            'amount_to_next_slab' => $row['amountToNextSlab'] === null ? null : (float) $row['amountToNextSlab'],
            'incentive' => (float) $row['incentive'],
            'bonus' => (float) $row['bonus'],
            'total_earned' => (float) $row['totalEarned'],
            'line_item_count' => $row['lineItemCount'],
        ];
    }

    /** @return array{id: int, min_achievement_percent: float, incentive_percent: float} */
    private function slabRow(IncentiveSlab $slab): array
    {
        return [
            'id' => $slab->id,
            'min_achievement_percent' => (float) $slab->min_achievement_percent,
            'incentive_percent' => (float) $slab->incentive_percent,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $lines
     * @return Collection<int, array<string, mixed>>
     */
    private function creditLines(Collection $lines): Collection
    {
        return $lines->map(fn (array $line): array => [
            'bill_id' => $line['bill']->id,
            'bill_number' => $line['bill']->bill_number,
            'billed_at' => $line['bill']->created_at?->toIso8601String(),
            'item_name' => $line['lineItem']->description,
            'role' => $line['role'],
            'other_staff' => $line['otherStaff']?->name,
            'basis' => (float) $line['basis'],
            'credit' => (float) $line['credit'],
            'percent' => (float) $line['percent'],
        ])->values();
    }
}
