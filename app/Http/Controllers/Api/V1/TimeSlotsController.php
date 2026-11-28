<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Appointments\StoreTimeSlotRequest;
use App\Http\Requests\Appointments\UpdateTimeSlotRequest;
use App\Http\Resources\Api\V1\TimeSlotResource;
use App\Repositories\Contracts\TimeSlotRepositoryInterface;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimeSlotsController extends Controller
{
    public function __construct(
        private TimeSlotRepositoryInterface $timeSlotRepository,
        private TenantContext $tenantContext,
        private BranchContext $branchContext,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        return response()->json([
            'data' => TimeSlotResource::collection($this->timeSlotRepository->getAll())->resolve(),
        ]);
    }

    public function store(StoreTimeSlotRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.create'), 403);

        $data = $request->validated();

        $timeSlot = $this->timeSlotRepository->create([
            'tenant_id' => $this->tenantContext->get()->id,
            'branch_id' => $this->branchContext->get()->id,
            'start_time' => $data['start_time'].':00',
            'end_time' => $data['end_time'].':00',
            'is_active' => $data['is_active'] ?? true,
        ]);

        return (new TimeSlotResource($timeSlot))->response()->setStatusCode(201);
    }

    public function update(UpdateTimeSlotRequest $request, string $subdomain, int $timeSlotId): TimeSlotResource
    {
        abort_unless($request->user()->can('appointments.edit'), 403);

        $timeSlot = $this->timeSlotRepository->findById($timeSlotId) ?? abort(404);

        $data = $request->validated();

        if (isset($data['start_time'])) {
            $data['start_time'] .= ':00';
        }

        if (isset($data['end_time'])) {
            $data['end_time'] .= ':00';
        }

        return new TimeSlotResource($this->timeSlotRepository->update($timeSlot, $data));
    }

    public function destroy(Request $request, string $subdomain, int $timeSlotId): JsonResponse
    {
        abort_unless($request->user()->can('appointments.delete'), 403);

        $timeSlot = $this->timeSlotRepository->findById($timeSlotId) ?? abort(404);

        $this->timeSlotRepository->delete($timeSlot);

        return response()->json(['message' => 'Time slot removed.']);
    }
}
