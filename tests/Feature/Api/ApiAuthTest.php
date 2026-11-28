<?php

namespace Tests\Feature\Api;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);
    }

    public function test_user_can_log_in_and_receives_token_permissions_and_branches(): void
    {
        $user = User::factory()->for($this->tenant)->create(['username' => 'owner1', 'password' => bcrypt('secret123')]);
        $user->assignRole('Owner');
        $this->assignToBranch($user);

        $response = $this->apiJson('POST', '/auth/login', ['username' => 'owner1', 'password' => 'secret123']);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'username', 'role'], 'permissions', 'branches', 'tenant' => ['name', 'slug']])
            ->assertJsonPath('branches.0.id', $this->branch->id);
        $this->assertContains('billing.create', $response->json('permissions'));
    }

    public function test_login_works_via_main_domain_slug_path(): void
    {
        User::factory()->for($this->tenant)->create(['username' => 'owner1', 'password' => bcrypt('secret123')]);

        $response = $this->postJson($this->apiSlugUrl('/auth/login'), ['username' => 'owner1', 'password' => 'secret123']);

        $response->assertOk()->assertJsonStructure(['token']);
    }

    public function test_login_rejects_wrong_password(): void
    {
        User::factory()->for($this->tenant)->create(['username' => 'owner1', 'password' => bcrypt('secret123')]);

        $response = $this->apiJson('POST', '/auth/login', ['username' => 'owner1', 'password' => 'nope']);

        $response->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_login_rejects_disabled_user(): void
    {
        User::factory()->for($this->tenant)->create([
            'username' => 'owner1',
            'password' => bcrypt('secret123'),
            'disabled_at' => now(),
        ]);

        $response = $this->apiJson('POST', '/auth/login', ['username' => 'owner1', 'password' => 'secret123']);

        $response->assertStatus(422);
    }

    public function test_user_of_another_tenant_cannot_log_in(): void
    {
        $other = Tenant::factory()->create(['subdomain' => 'other']);
        User::factory()->for($other)->create(['username' => 'stranger', 'password' => bcrypt('secret123')]);

        $response = $this->apiJson('POST', '/auth/login', ['username' => 'stranger', 'password' => 'secret123']);

        $response->assertStatus(422);
    }

    public function test_me_requires_a_token(): void
    {
        $response = $this->apiJson('GET', '/auth/me');

        $response->assertUnauthorized();
    }

    public function test_issued_token_authenticates_me_and_logout_revokes_it(): void
    {
        User::factory()->for($this->tenant)->create(['username' => 'owner1', 'password' => bcrypt('secret123')]);
        $token = $this->apiJson('POST', '/auth/login', ['username' => 'owner1', 'password' => 'secret123'])->json('token');

        $this->apiJson('GET', '/auth/me', [], ['Authorization' => "Bearer {$token}"])->assertOk();
        $this->apiJson('POST', '/auth/logout', [], ['Authorization' => "Bearer {$token}"])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_token_from_another_tenant_host_is_rejected(): void
    {
        $other = Tenant::factory()->create(['subdomain' => 'other']);
        $user = User::factory()->for($other)->create(['username' => 'stranger', 'password' => bcrypt('secret123')]);
        $token = $user->createToken('t')->plainTextToken;

        $response = $this->json('GET', $this->apiUrl('/auth/me'), [], ['Authorization' => "Bearer {$token}"]);

        $response->assertUnauthorized();
    }
}
