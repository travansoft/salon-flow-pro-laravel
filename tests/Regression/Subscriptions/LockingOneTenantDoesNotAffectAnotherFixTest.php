<?php

namespace Tests\Regression\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Branch;
use App\Models\MainDomain;
use App\Models\PaymentRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SubscriptionService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LockingOneTenantDoesNotAffectAnotherFixTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $locked;

    private Tenant $healthy;

    private User $healthyOwner;

    protected function setUp(): void
    {
        parent::setUp();

        MainDomain::factory()->create(['domain' => 'salonflow.test']);
        $this->seed(PermissionSeeder::class);

        $this->locked = Tenant::factory()->create(['subdomain' => 'lockedsalon']);
        $this->healthy = Tenant::factory()->create(['subdomain' => 'healthysalon']);
        $this->healthyOwner = $this->ownerFor($this->healthy);
    }

    private function ownerFor(Tenant $tenant): User
    {
        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->for($tenant)->create();
        $user->assignRole('Owner');
        $user->branches()->attach($branch->id);

        return $user;
    }

    public function test_locking_tenant_a_does_not_block_writes_for_tenant_b(): void
    {
        app(SubscriptionService::class)->lock($this->locked, 'Test');

        $response = $this->actingAs($this->healthyOwner)->post('http://healthysalon.salonflow.test/clients', ['name' => 'Priya', 'phone' => '9000000001']);

        $this->assertStringNotContainsString('/subscription', (string) $response->headers->get('Location'));
        $this->assertSame(SubscriptionStatus::Active, $this->healthy->refresh()->subscription_status);
    }

    public function test_locked_tenant_a_is_still_blocked_while_b_is_fine(): void
    {
        app(SubscriptionService::class)->lock($this->locked, 'Test');
        $lockedOwner = $this->ownerFor($this->locked);

        $this->actingAs($lockedOwner)->post('http://lockedsalon.salonflow.test/clients', ['name' => 'Priya'])
            ->assertRedirect('http://lockedsalon.salonflow.test/subscription');
    }

    public function test_expiry_command_only_locks_the_expired_tenant(): void
    {
        $this->locked->update(['subscription_status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->subDay()]);
        $this->healthy->update(['subscription_status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addDays(20)]);

        $this->artisan('subscriptions:expire-trials')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Locked, $this->locked->refresh()->subscription_status);
        $this->assertSame(SubscriptionStatus::Trialing, $this->healthy->refresh()->subscription_status);
    }

    public function test_payment_requests_are_only_visible_to_their_own_tenant(): void
    {
        PaymentRequest::factory()->create(['tenant_id' => $this->locked->id, 'utr' => 'LOCKED-ONLY-REF']);

        $this->actingAs($this->healthyOwner)->get('http://healthysalon.salonflow.test/subscription')
            ->assertOk()
            ->assertDontSee('LOCKED-ONLY-REF');
    }
}
