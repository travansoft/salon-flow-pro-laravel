<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApiLoginRequest;
use App\Models\User;
use App\Services\SalonSubscriptionService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private TenantContext $tenantContext,
        private SalonSubscriptionService $salonSubscriptions,
    ) {}

    public function login(ApiLoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->where('username', $data['username'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isLoginEnabled()) {
            return response()->json([
                'message' => 'Invalid credentials.',
                'errors' => ['username' => ['Invalid credentials.']],
            ], 422);
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            ...$this->profilePayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->profilePayload($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    /** @return array<string, mixed> */
    private function profilePayload(User $user): array
    {
        $tenant = $this->tenantContext->get();

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->getRoleNames()->first(),
            ],
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'branches' => $user->branches()->where('branches.is_active', true)->orderBy('branches.id')->get(['branches.id', 'branches.name'])->map(fn ($branch): array => [
                'id' => $branch->id,
                'name' => $branch->name,
            ])->values(),
            'tenant' => [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'gst_inclusive' => (bool) $tenant->gst_inclusive,
                'default_gst_rate' => (float) $tenant->default_gst_rate,
                'check_staff_availability' => (bool) $tenant->check_staff_availability,
            ],
            'subscription' => $this->salonSubscriptions->summary($tenant),
        ];
    }
}
