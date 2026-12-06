<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class SubscriptionPageTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);
        $this->seed(PlanSeeder::class);

        $this->tenant->update([
            'plan_id' => Plan::query()->where('slug', 'growth')->value('id'),
            'subscription_status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->addDays(5),
        ]);

        $this->owner = $this->userWithRole('Owner');
    }

    private function userWithRole(string $role, ?Tenant $tenant = null): User
    {
        $user = User::factory()->for($tenant ?? $this->tenant)->create();
        $user->assignRole($role);

        if ($tenant === null) {
            $this->assignToBranch($user);
        }

        return $user;
    }

    /** @return array<string, mixed> */
    private function paymentPayload(array $overrides = []): array
    {
        return array_merge([
            'plan_id' => $this->tenant->plan_id,
            'period' => 'monthly',
            'paid_on' => now()->toDateString(),
            'mode' => 'neft',
            'utr' => 'NEFT0000123456',
        ], $overrides);
    }

    public function test_owner_sees_plan_validity_amount_due_and_gst_total(): void
    {
        $response = $this->actingAs($this->owner)->getFromTenant('/subscription/plans');

        $response->assertOk()
            ->assertSee('Growth')
            ->assertSee('Free trial')
            ->assertSee('5 days')
            ->assertSee('999.00')
            ->assertSee('179.82')
            ->assertSee('1,178.82')
            ->assertSee('18% GST');
    }

    public function test_custom_price_overrides_plan_price_in_amount_due(): void
    {
        $this->tenant->update(['custom_price' => 750]);

        $response = $this->actingAs($this->owner)->getFromTenant('/subscription/plans');

        $response->assertSee('750.00')->assertSee('135.00')->assertSee('885.00');
    }

    public function test_trial_banner_shows_in_layout_when_seven_days_or_fewer_remain(): void
    {
        $this->actingAs($this->owner)->getFromTenant('/dashboard')->assertSee('Free trial: 5 days left');
    }

    public function test_no_banner_when_trial_has_plenty_of_time(): void
    {
        $this->tenant->update(['trial_ends_at' => now()->addDays(12)]);

        $this->actingAs($this->owner)->getFromTenant('/dashboard')->assertDontSee('days left.');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->getFromTenant('/subscription/plans')->assertRedirect();
        $this->assertGuest();
    }
}
