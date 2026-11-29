<?php

namespace Tests\Regression\Subscriptions;

use App\Services\TenantProvisioningService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class FailedSignupLeavesNoOrphanFixTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
    }

    public function test_failed_provisioning_no_longer_leaves_an_orphan_tenant_branch_or_user(): void
    {
        Role::query()->delete();

        try {
            app(TenantProvisioningService::class)->provision([
                'salon_name' => 'Glow Studio',
                'owner_name' => 'Asha Nair',
                'email' => 'asha@example.com',
                'phone' => '9876543210',
                'username' => 'asha',
                'password' => 'secret-pass-1',
            ]);
            $this->fail('Provisioning should have failed without the Owner role.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('tenants', 0);
            $this->assertDatabaseCount('branches', 0);
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('user_branch', 0);
        }
    }

    public function test_failed_registration_over_http_leaves_nothing_and_sends_no_mail(): void
    {
        Role::query()->delete();

        $response = $this->post($this->mainUrl('/register'), $this->registrationPayload());

        $response->assertStatus(500);
        $this->assertDatabaseCount('tenants', 0);
        Mail::assertNothingQueued();
    }

    public function test_slug_is_free_again_after_a_failed_signup(): void
    {
        Role::query()->delete();
        $this->post($this->mainUrl('/register'), $this->registrationPayload());
        $this->seed(PermissionSeeder::class);

        $this->post($this->mainUrl('/register'), $this->registrationPayload());

        $this->assertDatabaseHas('tenants', ['slug' => 'glow-studio']);
        $this->assertDatabaseMissing('tenants', ['slug' => 'glow-studio-2']);
    }
}
