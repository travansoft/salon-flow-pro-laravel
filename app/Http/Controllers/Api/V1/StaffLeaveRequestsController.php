<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\DecideLeaveRequestRequest;
use App\Http\Requests\Staff\StoreLeaveRequestRequest;
use App\Http\Resources\Api\V1\LeaveRequestResource;
use App\Models\StaffLeaveRequest;
use App\Repositories\Contracts\StaffLeaveRequestRepositoryInterface;
use App\Services\LeaveRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StaffLeaveRequestsController extends Controller
{
    public function __construct(
        private StaffLeaveRequestRepositoryInterface $leaveRequestRepository,
        private LeaveRequestService $leaveRequestService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('staff.view'), 403);

        return LeaveRequestResource::collection($this->leaveRequestRepository->getPending()->load('staffProfile'));
    }

    public function store(StoreLeaveRequestRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('staff.edit'), 403);

        $leaveRequest = $this->leaveRequestService->request($request->validated());

        return (new LeaveRequestResource($leaveRequest->refresh()->load('staffProfile')))->response()->setStatusCode(201);
    }

    public function update(DecideLeaveRequestRequest $request, string $subdomain, StaffLeaveRequest $leaveRequest): LeaveRequestResource
    {
        abort_unless($request->user()->can('staff.edit'), 403);

        $data = $request->validated();

        $leaveRequest = $data['status'] === StaffLeaveRequest::StatusApproved
            ? $this->leaveRequestService->approve($leaveRequest, $request->user()->id, $data['decision_note'] ?? null)
            : $this->leaveRequestService->reject($leaveRequest, $request->user()->id, $data['decision_note'] ?? null);

        return new LeaveRequestResource($leaveRequest->load('staffProfile'));
    }
}
