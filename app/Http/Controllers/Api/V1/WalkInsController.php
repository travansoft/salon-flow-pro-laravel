<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StaffUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Appointments\AssignWalkInRequest;
use App\Http\Requests\Appointments\StoreWalkInRequest;
use App\Http\Resources\Api\V1\WalkInResource;
use App\Services\WalkInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalkInsController extends Controller
{
    public function __construct(private WalkInService $walkInService) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        return response()->json([
            'data' => WalkInResource::collection($this->walkInService->queue())->resolve(),
        ]);
    }

    public function store(StoreWalkInRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.create'), 403);

        $walkIn = $this->walkInService->join($request->validated());

        return (new WalkInResource($walkIn->load(['service', 'assignedStaffProfile'])))->response()->setStatusCode(201);
    }

    public function assign(AssignWalkInRequest $request, string $subdomain, int $walkInId): JsonResponse|WalkInResource
    {
        abort_unless($request->user()->can('appointments.edit'), 403);

        $walkIn = $this->walkInService->findInQueue($walkInId) ?? abort(404);

        $data = $request->validated();

        try {
            $walkIn = $this->walkInService->assign($walkIn, $data['staff_profile_id'], $data['client_id']);
        } catch (StaffUnavailableException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => ['staff_profile_id' => [$exception->getMessage()]],
            ], 422);
        }

        return new WalkInResource($walkIn->load(['service', 'assignedStaffProfile']));
    }
}
