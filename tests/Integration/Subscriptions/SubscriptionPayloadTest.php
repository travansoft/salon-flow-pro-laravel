<?php

namespace Tests\Integration\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class SubscriptionPayloadTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);
        $this->seed(PlanSeeder::class);

        $user = User::factory()->for($this->tenant)->create(['username' => 'owner1', 'password' => bcrypt('secret123')]);
        $user->assignRole('Owner');
        $this->assignToBranch($user);
    }

    public function test_login_payload_includes_trial_subscription_details(): void
    {
        $this->tenant->update([
            'plan_id' => Plan::query()->where('slug', 'growth')->value('id'),
            'subscription_status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->addDays(5),
        ]);

        $response = $this->apiJson('POST', '/auth/login', ['username' => 'owner1', 'password' => 'secret123']);

        $response->assertOk()
            ->assertJsonPath('subscription.status', 'trialing')
            ->assertJsonPath('subscription.plan.slug', 'growth')
            ->assertJsonPath('subscription.plan.name', 'Growth')
            ->assertJsonPath('subscription.days_left', 5)
            ->assertJsonPath('subscription.locked', false)
            ->assertJsonPath('subscription.renew_url', "http://salonflow.test/{$this->tenant->slug}/subscription");
        $this->assertSame($this->tenant->trial_ends_at->toIso8601String(), $response->json('subscription.valid_until'));
    }

    public function test_payload_for_unlimited_active_tenant_has_null_dates(): void
    {
        $response = $this->apiJson('POST', '/auth/login', ['username' => 'owner1', 'password' => 'secret123']);

        $response->assertOk()
            ->assertJsonPath('subscription.status', 'active')
            ->assertJsonPath('subscription.plan', null)
            ->assertJsonPath('subscription.valid_until', null)
            ->assertJsonPath('subscription.days_left', null)
            ->assertJsonPath('subscription.locked', false);
    }

    public function test_me_endpoint_reports_locked_expired_trial(): void
    {
        $this->tenant->update([
            'subscription_status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->subDays(2),
        ]);
        $user = User::query()->withoutGlobalScopes()->where('username', 'owner1')->firstOrFail();

        $response = $this->actingAsApi($user)->withHeader('X-Branch-Id', (string) $this->branch->id)->apiJson('GET', '/auth/me');

        $response->assertOk()
            ->assertJsonPath('subscription.locked', true)
            ->assertJsonPath('subscription.days_left', 0)
            ->assertJsonPath('user.username', 'owner1');
    }

    public function test_existing_login_payload_keys_are_unchanged(): void
    {
        $response = $this->apiJson('POST', '/auth/login', ['username' => 'owner1', 'password' => 'secret123']);

        $response->assertJsonStructure([
            'token',
            'user' => ['id', 'name', 'username', 'role'],
            'permissions',
            'branches',
            'tenant' => ['name', 'slug', 'gst_inclusive', 'default_gst_rate', 'check_staff_availability'],
            'subscription' => ['status', 'plan', 'valid_until', 'days_left', 'locked', 'renew_url'],
        ]);
    }
}
