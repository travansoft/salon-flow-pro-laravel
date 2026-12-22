<?php

namespace Tests\Feature\Memberships;

use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class MembershipAccessTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_manager_can_open_memberships_and_plans(): void
    {
        $manager = $this->userWithRole('Manager');

        $this->actingAs($manager)->getFromTenant('/memberships')->assertOk();
        $this->actingAs($manager)->getFromTenant('/memberships/plans')->assertOk();
        $this->actingAs($manager)->getFromTenant('/memberships/plans/create')->assertOk();
        $this->actingAs($manager)->getFromTenant('/memberships/assign')->assertOk();
    }

    public function test_front_desk_cannot_open_memberships(): void
    {
        $frontDesk = $this->userWithRole('FrontDesk');

        $this->actingAs($frontDesk)->getFromTenant('/memberships')->assertForbidden();
        $this->actingAs($frontDesk)->getFromTenant('/memberships/plans/create')->assertForbidden();
    }

    public function test_director_can_view_but_not_create_plans(): void
    {
        $director = $this->userWithRole('Director');
        $director->givePermissionTo('memberships.view');

        $this->actingAs($director)->getFromTenant('/memberships/plans')->assertOk();
        $this->actingAs($director)->postToTenant('/memberships/plans', ['name' => 'X'])->assertForbidden();
    }

    public function test_only_deleters_can_remove_a_plan(): void
    {
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id]);
        $viewer = $this->userWithRole('Director');
        $viewer->givePermissionTo('memberships.view');

        $this->actingAs($viewer)->deleteFromTenant("/memberships/plans/{$plan->id}")->assertForbidden();
        $this->actingAs($this->userWithRole('Manager'))->deleteFromTenant("/memberships/plans/{$plan->id}")->assertRedirect();
        $this->assertSoftDeleted('membership_plans', ['id' => $plan->id]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->getFromTenant('/memberships')->assertRedirect('/login');
    }

    public function test_manager_can_create_a_plan_through_the_form(): void
    {
        $response = $this->actingAs($this->userWithRole('Manager'))->postToTenant('/memberships/plans', [
            'name' => 'Gold',
            'fee' => 2000,
            'duration_years' => 2,
            'discount_percent' => 12,
            'applies_to_products' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('membership_plans', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Gold',
            'duration_years' => 2,
            'applies_to_products' => true,
            'stackable' => false,
        ]);
    }

    public function test_plan_validation_rejects_bad_discount(): void
    {
        $response = $this->actingAs($this->userWithRole('Manager'))->postToTenant('/memberships/plans', [
            'name' => 'Bad', 'fee' => 1, 'duration_years' => 1, 'discount_percent' => 150,
        ]);

        $response->assertSessionHasErrors('discount_percent');
    }

    public function test_dashboard_lists_memberships_expiring_soon_for_manager(): void
    {
        $client = $this->client();
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Silver']);
        ClientMembership::factory()->create([
            'tenant_id' => $this->tenant->id, 'client_id' => $client->id, 'membership_plan_id' => $plan->id,
            'starts_on' => now()->subYear()->toDateString(), 'ends_on' => now()->addDays(3)->toDateString(),
        ]);

        $response = $this->actingAs($this->userWithRole('Manager'))->getFromTenant('/dashboard');

        $response->assertOk()->assertSee('Memberships expiring in 7 days')->assertSee($client->name);
    }

    public function test_expiry_alert_days_are_editable(): void
    {
        $response = $this->actingAs($this->userWithRole('Manager'))
            ->putToTenant('/memberships/settings', ['membership_expiry_alert_days' => 14]);

        $response->assertRedirect();
        $this->assertSame(14, $this->tenant->fresh()->membership_expiry_alert_days);
    }
}
