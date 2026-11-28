<?php

namespace Tests\Feature\Api\Team;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class TeamApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
    }

    /** @return array<string, mixed> */
    private function userPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Person',
            'username' => 'newperson',
            'password' => 'password123',
            'roles' => ['FrontDesk'],
            'branch_ids' => [$this->branch->id],
        ], $overrides);
    }

    public function test_owner_lists_users_with_seat_usage(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('GET', '/users');

        $response->assertOk()
            ->assertJsonPath('data.0.username', 'owner1')
            ->assertJsonPath('data.0.is_self', true)
            ->assertJsonPath('meta.active_user_count', 1)
            ->assertJsonStructure(['meta' => ['user_limit']]);
    }

    public function test_options_return_assignable_roles_and_active_branches(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('GET', '/users/options');

        $response->assertOk()
            ->assertJsonFragment(['name' => 'FrontDesk'])
            ->assertJsonFragment(['id' => $this->branch->id]);
    }

    public function test_owner_can_create_user(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('POST', '/users', $this->userPayload());

        $response->assertCreated()
            ->assertJsonPath('data.username', 'newperson')
            ->assertJsonPath('data.roles.0', 'FrontDesk')
            ->assertJsonPath('data.login_enabled', true);
    }

    public function test_create_user_validates_input(): void
    {
        $this->actingAsApi($this->owner)->apiJson('POST', '/users', [])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'username', 'password', 'roles', 'branch_ids']);

        $this->actingAsApi($this->owner)->apiJson('POST', '/users', $this->userPayload(['username' => 'owner1']))
            ->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_owner_can_update_user_without_password(): void
    {
        $user = $this->makeUserWithRole('FrontDesk', 'front1');

        $response = $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$user->id}", [
            'name' => 'Renamed',
            'username' => 'front1',
            'roles' => ['Manager'],
            'branch_ids' => [$this->branch->id],
        ]);

        $response->assertOk()->assertJsonPath('data.name', 'Renamed')->assertJsonPath('data.roles.0', 'Manager');
    }

    public function test_owner_can_disable_and_enable_login(): void
    {
        $user = $this->makeUserWithRole('FrontDesk', 'front1');

        $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$user->id}/toggle-login")
            ->assertOk()->assertJsonPath('data.login_enabled', false);

        $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$user->id}/toggle-login")
            ->assertOk()->assertJsonPath('data.login_enabled', true);
    }

    public function test_unknown_user_returns_404(): void
    {
        $this->actingAsApi($this->owner)->apiJson('GET', '/users/999999')->assertNotFound();
    }

    public function test_front_desk_cannot_manage_users_or_roles(): void
    {
        $frontDesk = $this->makeUserWithRole('FrontDesk', 'front1');

        $this->actingAsApi($frontDesk)->apiJson('GET', '/users')->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('POST', '/users', $this->userPayload())->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('GET', '/roles')->assertForbidden();
    }

    public function test_guest_gets_unauthorized(): void
    {
        $this->apiJson('GET', '/users')->assertUnauthorized();
        $this->apiJson('GET', '/roles')->assertUnauthorized();
    }

    public function test_roles_index_lists_built_in_and_custom_roles(): void
    {
        Role::factory()->create(['name' => 'Receptionist', 'tenant_id' => $this->tenant->id]);

        $response = $this->actingAsApi($this->owner)->apiJson('GET', '/roles');

        $response->assertOk()
            ->assertJsonFragment(['name' => 'Owner', 'is_built_in' => true])
            ->assertJsonFragment(['name' => 'Receptionist', 'editable' => true]);
    }

    public function test_matrix_returns_module_action_grid(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('GET', '/roles/matrix');

        $response->assertOk()
            ->assertJsonPath('actions.0', 'view')
            ->assertJsonPath('modules.clients.view', 'clients.view');
    }

    public function test_owner_can_create_show_update_and_delete_custom_role(): void
    {
        $created = $this->actingAsApi($this->owner)->apiJson('POST', '/roles', [
            'name' => 'Receptionist',
            'permissions' => ['clients.view', 'clients.create'],
        ])->assertCreated();
        $id = $created->json('data.id');

        $this->actingAsApi($this->owner)->apiJson('GET', "/roles/{$id}")
            ->assertOk()->assertJsonPath('data.permission_count', 2)->assertJsonStructure(['matrix' => ['modules']]);

        $this->actingAsApi($this->owner)->apiJson('PUT', "/roles/{$id}", [
            'name' => 'Receptionist',
            'permissions' => ['clients.view'],
        ])->assertOk()->assertJsonPath('data.permission_count', 1);

        $this->actingAsApi($this->owner)->apiJson('DELETE', "/roles/{$id}")->assertOk();
    }

    public function test_role_validation_and_system_role_edit_is_not_found(): void
    {
        $this->actingAsApi($this->owner)->apiJson('POST', '/roles', [])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'permissions']);

        $manager = Role::where('name', 'Manager')->first();

        $this->actingAsApi($this->owner)->apiJson('PUT', "/roles/{$manager->id}", ['name' => 'Manager', 'permissions' => ['clients.view']])
            ->assertNotFound();
    }

    public function test_cannot_delete_role_assigned_to_users(): void
    {
        $role = Role::factory()->create(['name' => 'Receptionist', 'tenant_id' => $this->tenant->id]);
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);

        $this->actingAsApi($this->owner)->apiJson('DELETE', "/roles/{$role->id}")
            ->assertStatus(422)->assertJsonValidationErrors('role');
    }
}
