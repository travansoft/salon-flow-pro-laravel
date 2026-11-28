<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\SaveUserRequest;
use App\Http\Resources\Api\V1\BranchResource;
use App\Http\Resources\Api\V1\ManagedUserResource;
use App\Models\User;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use App\Services\SuperAdmin\TenantUserService;
use App\Services\TenantContext;
use App\Services\TenantLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    public function __construct(
        private TenantUserRepositoryInterface $tenantUserRepository,
        private TenantUserService $tenantUserService,
        private RoleRepositoryInterface $roleRepository,
        private BranchRepositoryInterface $branchRepository,
        private TenantLimits $tenantLimits,
        private TenantContext $tenantContext,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('users.view'), 403);

        $tenant = $this->tenantContext->get();
        $users = $this->tenantUserRepository->getByTenant($tenant)->load(['branches', 'roles']);

        return response()->json([
            'data' => ManagedUserResource::collection($users)->resolve($request),
            'meta' => [
                'active_user_count' => $this->tenantLimits->activeUserCount($tenant),
                'user_limit' => $tenant->userLimit(),
            ],
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('users.view'), 403);

        $roles = $this->roleRepository->getAssignableByTenant($this->tenantContext->get()->id);

        return response()->json([
            'roles' => $roles->map(fn ($role): array => [
                'name' => $role->name,
                'description' => $role->description,
            ])->values(),
            'branches' => BranchResource::collection($this->branchRepository->getActive())->resolve($request),
        ]);
    }

    public function show(Request $request, string $subdomain, User $managedUser): JsonResponse
    {
        abort_unless($request->user()->can('users.view'), 403);

        return response()->json(['data' => (new ManagedUserResource($managedUser->load(['branches', 'roles'])))->resolve($request)]);
    }

    public function store(SaveUserRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('users.create'), 403);

        $user = $this->tenantUserService->create($this->tenantContext->get(), $request->validated());

        return response()->json(['data' => (new ManagedUserResource($user->load(['branches', 'roles'])))->resolve($request)], 201);
    }

    public function update(SaveUserRequest $request, string $subdomain, User $managedUser): JsonResponse
    {
        abort_unless($request->user()->can('users.edit'), 403);

        $data = $request->validated();

        if ($managedUser->is($request->user())) {
            unset($data['roles']);
        }

        $user = $this->tenantUserService->update($managedUser, $data);

        return response()->json(['data' => (new ManagedUserResource($user->load(['branches', 'roles'])))->resolve($request)]);
    }

    public function toggleLogin(Request $request, string $subdomain, User $managedUser): JsonResponse
    {
        abort_unless($request->user()->can('users.edit'), 403);

        if ($managedUser->is($request->user())) {
            return response()->json([
                'message' => 'You cannot disable your own login.',
                'errors' => ['user' => ['You cannot disable your own login.']],
            ], 422);
        }

        $user = $managedUser->isLoginEnabled()
            ? $this->tenantUserService->disableLogin($managedUser)
            : $this->tenantUserService->enableLogin($managedUser);

        if (! $user->isLoginEnabled()) {
            $user->tokens()->delete();
        }

        return response()->json(['data' => (new ManagedUserResource($user->load(['branches', 'roles'])))->resolve($request)]);
    }
}
