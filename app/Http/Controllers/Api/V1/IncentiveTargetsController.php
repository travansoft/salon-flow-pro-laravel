<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CatalogItemType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Incentive\CopyStaffTargetsRequest;
use App\Http\Requests\Incentive\IncentiveMonthRequest;
use App\Http\Requests\Incentive\SetStaffTargetsRequest;
use App\Models\StaffProfile;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Services\IncentiveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class IncentiveTargetsController extends Controller
{
    public function __construct(
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private IncentiveService $incentiveService,
    ) {}

    public function index(IncentiveMonthRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        return response()->json($this->payload($request->month(), $request->type()));
    }

    public function store(SetStaffTargetsRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        $this->incentiveService->setTargets($request->month(), $request->targets(), $request->type());

        return response()->json($this->payload($request->month(), $request->type()));
    }

    public function copy(CopyStaffTargetsRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        $copied = $this->incentiveService->copyTargets($request->fromMonth(), $request->toMonth(), $request->type());

        return response()->json([
            'copied' => $copied,
            ...$this->payload($request->toMonth(), $request->type()),
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(Carbon $month, CatalogItemType $type): array
    {
        $targets = $this->incentiveService->targetsForMonth($month, $type);

        return [
            'month' => $month->format('Y-m'),
            'type' => $type->value,
            'data' => $this->staffProfileRepository->getActive()->map(fn (StaffProfile $staff): array => [
                'staff_profile_id' => $staff->id,
                'name' => $staff->name,
                'target' => $targets->has($staff->id) ? (float) $targets->get($staff->id) : null,
            ])->values(),
        ];
    }
}
