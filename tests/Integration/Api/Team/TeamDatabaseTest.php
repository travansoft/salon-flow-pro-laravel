<?php

namespace Tests\Integration\Api\Team;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class TeamDatabaseTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
    }

    public function test_created_user_is_persisted_with_hashed_password_role_and_branch(): void
    {
        $this->actingAsApi($this->owner)->apiJson('POST', '/users', [
            'name' => 'Stylist One',
            'username' => 'stylistone',
            'password' => 'password123',
            'roles' => ['Stylist'],
            'branch_ids' => [$this->branch->id],
        ])->assertCreated();

        $user = User::where('username', 'stylistone')->first();
        $this->assertSame($this->tenant->id, $user->tenant_id);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertTrue($user->hasRole('Stylist'));
        $this->assertDatabaseHas('user_branch', ['user_id' => $user->id, 'branch_id' => $this->branch->id]);
    }

    public function test_toggle_login_sets_and_clears_disabled_at(): void
    {
        $user = $this->makeUserWithRole('FrontDesk', 'front1');

        $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$user->id}/toggle-login")->assertOk();
        $this->assertNotNull($user->fresh()->disabled_at);

        $this->actingAsApi($this->owner)->apiJson('PUT', "/users/{$user->id}/toggle-login")->assertOk();
        $this->assertNull($user->fresh()->disabled_at);
    }

    public function test_created_role_persists_tenant_and_permissions(): void
    {
        $this->actingAsApi($this->owner)->apiJson('POST', '/roles', [
            'name' => 'Cashier',
            'description' => 'Handles billing',
            'permissions' => ['billing.view', 'billing.create'],
        ])->assertCreated();

        $role = Role::where('name', 'Cashier')->first();
        $this->assertSame($this->tenant->id, $role->tenant_id);
        $this->assertEqualsCanonicalizing(['billing.view', 'billing.create'], $role->permissions->pluck('name')->all());
    }

    public function test_users_from_other_tenants_are_not_listed_or_reachable(): void
    {
        $otherTenant = Tenant::factory()->create(['subdomain' => 'other']);
        $stranger = User::factory()->for($otherTenant)->create(['username' => 'stranger']);

        $this->actingAsApi($this->owner)->apiJson('GET', '/users')->assertJsonMissing(['username' => 'stranger']);
        $this->actingAsApi($this->owner)->apiJson('GET', "/users/{$stranger->id}")->assertNotFound();
    }
}
