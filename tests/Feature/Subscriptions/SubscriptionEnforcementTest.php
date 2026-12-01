<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class SubscriptionEnforcementTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, RegistersSalons;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);

        $this->owner = User::factory()->for($this->tenant)->create(['username' => 'owner1', 'password' => bcrypt('secret123')]);
        $this->owner->assignRole('Owner');
        $this->assignToBranch($this->owner);
    }

    private function lockTenant(): void
    {
        $this->tenant->update(['subscription_status' => SubscriptionStatus::Locked]);
    }

    public function test_unlocked_tenant_can_write_on_web(): void
    {
        $response = $this->actingAs($this->owner)->postToTenant('/clients', ['name' => 'Priya', 'phone' => '9000000001']);

        $this->assertNotSame(402, $response->status());
        $this->assertStringNotContainsString('/subscription', (string) $response->headers->get('Location'));
    }

    public function test_locked_tenant_can_still_read_pages_on_web(): void
    {
        $this->lockTenant();

        $this->actingAs($this->owner)->getFromTenant('/clients')->assertOk();
        $this->actingAs($this->owner)->getFromTenant('/dashboard')->assertOk();
    }

    public function test_locked_tenant_write_redirects_to_subscription_page_with_error(): void
    {
        $this->lockTenant();

        $response = $this->actingAs($this->owner)->postToTenant('/clients', ['name' => 'Priya', 'phone' => '9000000001']);

        $response->assertRedirect($this->tenantUrl('/subscription'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_locked_tenant_put_and_delete_are_blocked_on_web(): void
    {
        $this->lockTenant();

        $this->actingAs($this->owner)->putToTenant('/settings', ['phone' => '123'])->assertRedirect($this->tenantUrl('/subscription'));
        $this->actingAs($this->owner)->deleteFromTenant("/branches/{$this->branch->id}")->assertRedirect($this->tenantUrl('/subscription'));
    }

    public function test_locked_tenant_can_open_subscription_page_and_see_banner(): void
    {
        $this->lockTenant();

        $this->actingAs($this->owner)->getFromTenant('/subscription')
            ->assertOk()
            ->assertSee('Your subscription has expired');
    }

    public function test_locked_tenant_can_submit_payment_request(): void
    {
        $this->lockTenant();

        $this->seed(PlanSeeder::class);

        $response = $this->actingAs($this->owner)->postToTenant('/subscription/payment-requests', [
            'plan_id' => Plan::query()->where('slug', 'growth')->value('id'),
            'period' => 'monthly',
            'paid_on' => now()->toDateString(),
            'mode' => 'upi',
            'utr' => 'UTR123456789',
        ]);

        $response->assertRedirect($this->tenantUrl('/subscription'));
        $this->assertDatabaseHas('payment_requests', ['tenant_id' => $this->tenant->id, 'utr' => 'UTR123456789']);
    }

    public function test_locked_tenant_can_log_in_and_log_out_on_web(): void
    {
        $this->lockTenant();

        $this->postToTenant('/login', ['username' => 'owner1', 'password' => 'secret123'])->assertRedirect();
        $this->assertAuthenticatedAs($this->owner);

        $this->postToTenant('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_locked_tenant_can_change_password(): void
    {
        $this->lockTenant();

        $response = $this->actingAs($this->owner)->putToTenant('/change-password', [
            'current_password' => 'secret123',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ]);

        $response->assertRedirect($this->tenantUrl('/profile'));
    }

    public function test_trial_past_its_end_date_is_locked_even_before_the_command_runs(): void
    {
        $this->tenant->update([
            'subscription_status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->subDay(),
        ]);

        $this->actingAs($this->owner)->postToTenant('/clients', ['name' => 'Priya', 'phone' => '9000000001'])
            ->assertRedirect($this->tenantUrl('/subscription'));
    }

    public function test_locking_applies_on_slug_path_routes_too(): void
    {
        $this->lockTenant();

        $this->actingAs($this->owner)->post($this->bySlugUrl('/clients'), ['name' => 'Priya'])
            ->assertRedirect($this->bySlugUrl('/subscription'));
    }

    public function test_locked_api_writes_return_402_with_code(): void
    {
        $this->lockTenant();

        $response = $this->actingAsApi($this->owner)
            ->withHeader('X-Branch-Id', (string) $this->branch->id)
            ->apiJson('POST', '/clients', ['name' => 'Priya', 'phone' => '9000000001']);

        $response->assertStatus(402)
            ->assertJsonPath('code', 'subscription_locked')
            ->assertJsonStructure(['message', 'code', 'renew_url']);
    }

    public function test_locked_api_reads_still_work(): void
    {
        $this->lockTenant();

        $this->actingAsApi($this->owner)
            ->withHeader('X-Branch-Id', (string) $this->branch->id)
            ->apiJson('GET', '/auth/me')
            ->assertOk()
            ->assertJsonPath('subscription.locked', true);
    }

    public function test_locked_api_login_and_logout_still_work(): void
    {
        $this->lockTenant();

        $login = $this->apiJson('POST', '/auth/login', ['username' => 'owner1', 'password' => 'secret123']);

        $login->assertOk()->assertJsonPath('subscription.status', 'locked');
    }

    public function test_unlocked_api_write_is_not_blocked(): void
    {
        $response = $this->actingAsApi($this->owner)
            ->withHeader('X-Branch-Id', (string) $this->branch->id)
            ->apiJson('POST', '/clients', ['name' => 'Priya', 'phone' => '9000000001']);

        $this->assertNotSame(402, $response->status());
    }

    public function test_pending_verification_tenant_cannot_be_reached(): void
    {
        $this->tenant->update(['is_active' => false, 'subscription_status' => SubscriptionStatus::PendingVerification]);

        $this->getFromTenant('/login')->assertNotFound();
    }
}
