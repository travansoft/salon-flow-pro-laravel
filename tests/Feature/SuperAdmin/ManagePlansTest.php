<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class ManagePlansTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
    }

    /** @return array<string, mixed> */
    private function validPlan(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Studio',
            'slug' => 'studio',
            'price_monthly' => 699,
            'price_yearly' => 6990,
            'extra_branch_price' => 299,
            'max_users' => 8,
            'max_branches' => 2,
            'features' => ['billing', 'reports'],
            'sort_order' => 4,
            'is_active' => 1,
        ], $overrides);
    }

    public function test_super_admin_can_list_plans(): void
    {
        Plan::factory()->create(['name' => 'Alpha Plan']);

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/plans');

        $response->assertOk()->assertSee('Alpha Plan');
    }

    public function test_super_admin_can_create_a_plan(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/plans', $this->validPlan());

        $response->assertRedirect();
        $plan = Plan::where('slug', 'studio')->firstOrFail();
        $this->assertSame(['billing', 'reports'], $plan->features);
        $this->assertSame('699.00', $plan->price_monthly);
    }

    public function test_unknown_feature_keys_are_rejected(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/plans', $this->validPlan(['features' => ['teleport']]));

        $response->assertSessionHasErrors('features.0');
    }

    public function test_plan_requires_name_slug_and_price(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/plans', []);

        $response->assertSessionHasErrors(['name', 'slug', 'price_monthly', 'max_users', 'max_branches']);
    }

    public function test_plan_slug_must_be_unique(): void
    {
        Plan::factory()->create(['slug' => 'studio']);

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/plans', $this->validPlan());

        $response->assertSessionHasErrors('slug');
    }

    public function test_super_admin_can_update_a_plan(): void
    {
        $plan = Plan::factory()->create(['slug' => 'studio', 'price_monthly' => 499]);

        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin("/plans/{$plan->id}", $this->validPlan(['price_monthly' => 599]));

        $response->assertRedirect();
        $this->assertSame('599.00', $plan->refresh()->price_monthly);
    }

    public function test_super_admin_can_disable_and_enable_a_plan(): void
    {
        $plan = Plan::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin("/plans/{$plan->id}/toggle");
        $this->assertFalse($plan->refresh()->is_active);

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin("/plans/{$plan->id}/toggle");
        $this->assertTrue($plan->refresh()->is_active);
    }

    public function test_super_admin_can_delete_an_unused_plan(): void
    {
        $plan = Plan::factory()->create();

        $response = $this->actingAs($this->admin, 'super_admin')->deleteFromSuperAdmin("/plans/{$plan->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
    }

    public function test_plan_in_use_by_tenants_cannot_be_deleted(): void
    {
        $plan = Plan::factory()->create();
        Tenant::factory()->create(['plan_id' => $plan->id]);

        $response = $this->actingAs($this->admin, 'super_admin')->deleteFromSuperAdmin("/plans/{$plan->id}");

        $response->assertSessionHasErrors('plan');
        $this->assertDatabaseHas('plans', ['id' => $plan->id]);
    }

    public function test_default_trial_plan_cannot_be_deleted(): void
    {
        $plan = Plan::factory()->create(['slug' => 'growth']);
        app(PlatformSettingsService::class)->setMany([PlatformSettingsService::TrialPlanSlug => 'growth']);

        $response = $this->actingAs($this->admin, 'super_admin')->deleteFromSuperAdmin("/plans/{$plan->id}");

        $response->assertSessionHasErrors('plan');
        $this->assertDatabaseHas('plans', ['id' => $plan->id]);
    }

    public function test_guest_is_redirected_to_login_for_plans(): void
    {
        $response = $this->getFromSuperAdmin('/plans');

        $response->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_plans_are_reachable_on_the_admin_path_variant(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->get($this->superAdminByPathUrl('/plans'));

        $response->assertOk();
    }
}
