<?php

namespace App\Http\Controllers;

use App\Enums\CatalogItemType;
use App\Http\Requests\Incentive\CopyStaffTargetsRequest;
use App\Http\Requests\Incentive\IncentiveMonthRequest;
use App\Http\Requests\Incentive\SetStaffTargetsRequest;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Services\IncentiveService;
use App\Services\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class StaffTargetsController extends Controller
{
    public function __construct(
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private IncentiveService $incentiveService,
        private TenantUrl $tenantUrl,
    ) {}

    public function index(IncentiveMonthRequest $request): View
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        $month = $request->month();
        $type = $request->type();

        return view('admin.incentive.targets.index', [
            'month' => $month,
            'type' => $type,
            'staff' => $this->staffProfileRepository->getActive(),
            'targets' => $this->incentiveService->targetsForMonth($month, $type),
        ]);
    }

    public function store(SetStaffTargetsRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        $month = $request->month();
        $type = $request->type();

        $this->incentiveService->setTargets($month, $request->targets(), $type);

        return $this->redirectToMonth($month, $type)->with('status', "{$type->label()} targets saved.");
    }

    public function copy(CopyStaffTargetsRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        $copied = $this->incentiveService->copyTargets($request->fromMonth(), $request->toMonth(), $request->type());

        return $this->redirectToMonth($request->toMonth(), $request->type())->with('status', "Copied {$copied} targets.");
    }

    private function redirectToMonth(Carbon $month, CatalogItemType $type): RedirectResponse
    {
        return redirect($this->tenantUrl->route('staffTargets.index').'?'.http_build_query(['month' => $month->format('Y-m'), 'type' => $type->value]));
    }
}
