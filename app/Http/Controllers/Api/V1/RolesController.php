<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Roles\SaveRoleRequest;
use App\Models\Role;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Services\PermissionMatrix;
use App\Services\RoleService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class RolesController extends Controller
{
    public function __construct(
        private RoleRepositoryInterface $roleRepository,
        private RoleService $roleService,
        private PermissionMatrix $permissionMatrix,
        private TenantContext $tenantContext,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('roles.view'), 403);

        $tenantId = $this->tenantContext->get()->id;

        return response()->json([
            'data' => $this->roleRepository->getSystemRoles()
                ->merge($this->roleRepository->getOwnedByTenant($tenantId))
                ->map(fn (Role $role): array => $this->summary($role))
                ->values(),
        ]);
    }

    public function matrix(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('roles.view'), 403);

        $grantable = $this->roleRepository->getAllPermissions()
            ->filter(fn ($permission): bool => $request->user()->can($permission->name));

        return response()->json($this->permissionMatrix->build($grantable));
    }

    public function show(Request $request, string $subdomain, Role $role): JsonResponse
    {
        abort_unless($request->user()->can('roles.view'), 403);
        $this->abortUnlessVisible($role);

        return response()->json([
            'data' => $this->summary($role) + [
                'permissions' => $role->permissions->pluck('name')->values(),
            ],
            'matrix' => $this->permissionMatrix->build($this->roleRepository->getAllPermissions()),
        ]);
    }

    public function store(SaveRoleRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('roles.create'), 403);

        $role = $this->roleService->create($this->tenantContext->get(), $request->validated());

        return response()->json(['data' => $this->summary($role) + [
            'permissions' => $role->permissions->pluck('name')->values(),
        ]], 201);
    }

    public function update(SaveRoleRequest $request, string $subdomain, Role $role): JsonResponse
    {
        abort_unless($request->user()->can('roles.edit'), 403);
        $this->abortUnlessOwned($role);

        $data = $request->validated();
        $outOfReach = $role->permissions->pluck('name')->reject(fn (string $name): bool => $request->user()->can($name));
        $data['permissions'] = $outOfReach->merge($data['permissions'])->unique()->values()->all();

        $role = $this->roleService->update($role, $data);

        return response()->json(['data' => $this->summary($role) + [
            'permissions' => $role->permissions->pluck('name')->values(),
        ]]);
    }

    public function destroy(Request $request, string $subdomain, Role $role): JsonResponse
    {
        abort_unless($request->user()->can('roles.delete'), 403);
        $this->abortUnlessOwned($role);

        try {
            $this->roleService->delete($role);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => ['role' => [$exception->getMessage()]],
            ], 422);
        }

        return response()->json(['message' => 'Role deleted.']);
    }

    /** @return array<string, mixed> */
    private function summary(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'description' => $role->description,
            'is_system' => $role->isSystem(),
            'is_built_in' => $role->isBuiltIn(),
            'editable' => $role->tenant_id === $this->tenantContext->get()->id,
            'user_count' => $this->roleRepository->countUsers($role),
            'permission_count' => $role->permissions->count(),
        ];
    }

    private function abortUnlessVisible(Role $role): void
    {
        $isVisible = $role->isSystem() || $role->tenant_id === $this->tenantContext->get()->id;

        abort_unless($isVisible, 404);
    }

    private function abortUnlessOwned(Role $role): void
    {
        abort_unless($role->tenant_id === $this->tenantContext->get()->id, 404);
    }
}
