<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Memberships\AssignMembershipRequest;
use App\Models\ClientMembership;
use App\Repositories\Contracts\ClientRepositoryInterface;
use App\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class MembershipsController extends Controller
{
    public function __construct(
        private MembershipService $membershipService,
        private ClientRepositoryInterface $clientRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('memberships.view'), 403);

        return response()->json([
            'data' => $this->membershipService->memberships()->map(fn (ClientMembership $membership): array => $this->present($membership))->values(),
        ]);
    }

    public function expiring(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('memberships.view'), 403);

        $days = $request->integer('days') ?: $this->membershipService->expiryAlertDays();
        $days = min(max($days, 1), 365);

        return response()->json([
            'days' => $days,
            'data' => $this->membershipService->expiring($days)->map(fn (ClientMembership $membership): array => $this->present($membership))->values(),
        ]);
    }

    public function store(AssignMembershipRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('memberships.create'), 403);

        $data = $request->validated();

        try {
            $membership = $this->membershipService->assign(
                $this->clientRepository->findById((int) $data['client_id']),
                $this->membershipService->plans()->firstWhere('id', (int) $data['plan_id']),
                $request->user()->id,
                $data['starts_on'] ?? null,
                isset($data['bill_id']) ? (int) $data['bill_id'] : null,
                $data['payment_method'] ?? null,
                isset($data['staff_profile_id']) ? (int) $data['staff_profile_id'] : null,
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'errors' => ['plan_id' => [$exception->getMessage()]]], 422);
        }

        return response()->json(['data' => $this->present($membership->load(['client', 'plan']))], 201);
    }

    /** @return array<string, mixed> */
    private function present(ClientMembership $membership): array
    {
        return [
            'id' => $membership->id,
            'client_id' => $membership->client_id,
            'client_name' => $membership->client?->name,
            'client_phone' => $membership->client?->phone,
            'client' => ['id' => $membership->client_id, 'name' => $membership->client?->name, 'phone' => $membership->client?->phone],
            'plan_id' => $membership->membership_plan_id,
            'plan_name' => $membership->plan?->name,
            'plan' => ['id' => $membership->membership_plan_id, 'name' => $membership->plan?->name],
            'starts_on' => $membership->starts_on->toDateString(),
            'ends_on' => $membership->ends_on->toDateString(),
            'fee_paid' => (float) $membership->fee_paid,
            'bill_id' => $membership->bill_id,
            'status' => $this->membershipService->status($membership),
        ];
    }
}
