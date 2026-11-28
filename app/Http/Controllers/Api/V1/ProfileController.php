<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApiUpdatePasswordRequest;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private ProfileService $profileService) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->getRoleNames()->first(),
            'branches' => $user->branches()->get(['branches.id', 'branches.name'])
                ->map(fn ($branch): array => ['id' => $branch->id, 'name' => $branch->name])
                ->values(),
        ]]);
    }

    public function updatePassword(ApiUpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        $this->profileService->changePassword($user, $request->validated('password'));

        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password changed.']);
    }
}
