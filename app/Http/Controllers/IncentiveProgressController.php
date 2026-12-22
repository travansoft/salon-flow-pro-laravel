<?php

namespace App\Http\Controllers;

use App\Enums\CatalogItemType;
use App\Http\Requests\Incentive\IncentiveMonthRequest;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\IncentiveService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class IncentiveProgressController extends Controller
{
    public function __construct(private IncentiveService $incentiveService) {}

    public function index(IncentiveMonthRequest $request): View
    {
        $user = $request->user();

        abort_unless($user->can('incentives.view'), 403);

        $month = $request->month();
        $type = $request->type();
        $progress = $this->visibleProgress($user, $month, $type);

        $slabs = $this->incentiveService->getSlabs();

        return view('admin.incentive.progress.index', [
            'progress' => $progress,
            'month' => $month,
            'type' => $type,
            'serviceProgress' => $this->visibleProgress($user, $month, CatalogItemType::Service),
            'productProgress' => $this->visibleProgress($user, $month, CatalogItemType::Product),
            'slabs' => $slabs,
            'scalePercent' => max(100, (float) $slabs->max('min_achievement_percent')),
            'settings' => $this->incentiveService->getSettings(),
            'totalIncentive' => $progress->reduce(fn (string $carry, array $row) => bcadd($carry, $row['incentive'], 2), '0.00'),
            'totalBonus' => $progress->reduce(fn (string $carry, array $row) => bcadd($carry, $row['bonus'], 2), '0.00'),
            'totalAccrued' => $progress->reduce(fn (string $carry, array $row) => bcadd($carry, $row['totalEarned'], 2), '0.00'),
        ]);
    }

    public function show(IncentiveMonthRequest $request, string $subdomain, StaffProfile $staffProfile): View
    {
        $user = $request->user();

        abort_unless($user->can('incentives.view'), 403);

        $canSeeEveryone = $user->can('incentives.create') || $user->can('incentives.edit');

        abort_unless($canSeeEveryone || $user->staffProfile?->id === $staffProfile->id, 403);

        $month = $request->month();
        $type = $request->type();

        return view('admin.incentive.progress.show', [
            'staff' => $staffProfile,
            'month' => $month,
            'type' => $type,
            'creditLines' => $this->incentiveService->creditLinesFor($staffProfile, $month, $type),
            'progress' => $this->incentiveService->progressForAll($month, $type)->get($staffProfile->id),
        ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function visibleProgress(User $user, Carbon $month, CatalogItemType $type): Collection
    {
        $progress = $this->incentiveService->progressForAll($month, $type);

        if ($user->can('incentives.create') || $user->can('incentives.edit')) {
            return $progress;
        }

        $ownStaffProfile = $user->staffProfile;

        abort_unless($ownStaffProfile !== null, 403);

        return $progress->only([$ownStaffProfile->id]);
    }
}
