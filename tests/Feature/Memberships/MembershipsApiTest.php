<?php

namespace Tests\Feature\Memberships;

use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class MembershipsApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_manager_can_create_list_update_and_delete_plans(): void
    {
        $manager = $this->userWithRole('Manager');

        $id = $this->actingAsApi($manager)->apiJson('POST', '/memberships/plans', [
            'name' => 'Gold', 'fee' => 1500, 'duration_years' => 1, 'discount_percent' => 10,
        ])->assertCreated()->assertJsonPath('data.applies_to_products', false)->json('data.id');

        $this->actingAsApi($manager)->apiJson('GET', '/memberships/plans')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAsApi($manager)->apiJson('PUT', "/memberships/plans/{$id}", ['stackable' => true])
            ->assertOk()->assertJsonPath('data.stackable', true);
        $this->actingAsApi($manager)->apiJson('DELETE', "/memberships/plans/{$id}")->assertOk();
        $this->actingAsApi($manager)->apiJson('GET', '/memberships/plans')->assertJsonCount(0, 'data');
    }

    public function test_assigning_a_plan_sets_the_term_and_lists_client_details(): void
    {
        $manager = $this->userWithRole('Manager');
        $client = $this->client();
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'duration_years' => 2]);

        $response = $this->actingAsApi($manager)->apiJson('POST', '/memberships', [
            'client_id' => $client->id, 'plan_id' => $plan->id, 'starts_on' => '2030-01-01',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.starts_on', '2030-01-01')
            ->assertJsonPath('data.ends_on', '2031-12-31')
            ->assertJsonPath('data.client_name', $client->name)
            ->assertJsonPath('data.plan_name', $plan->name);

        $this->actingAsApi($manager)->apiJson('GET', '/memberships')->assertOk()
            ->assertJsonPath('data.0.client_phone', $client->phone)
            ->assertJsonPath('data.0.status', 'upcoming');
    }

    public function test_assigning_with_payment_creates_a_settled_bill(): void
    {
        $manager = $this->userWithRole('Manager');
        [, $staff] = $this->serviceWithStaff();
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'fee' => 1180]);

        $response = $this->actingAsApi($manager)->apiJson('POST', '/memberships', [
            'client_id' => $this->client()->id, 'plan_id' => $plan->id,
            'payment_method' => 'cash', 'staff_profile_id' => $staff->id,
        ]);

        $response->assertCreated();
        $this->assertNotNull($response->json('data.bill_id'));
        $this->assertDatabaseHas('bills', ['id' => $response->json('data.bill_id'), 'status' => 'paid']);
    }

    public function test_payment_without_staff_is_rejected(): void
    {
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($this->userWithRole('Manager'))->apiJson('POST', '/memberships', [
            'client_id' => $this->client()->id, 'plan_id' => $plan->id, 'payment_method' => 'cash',
        ])->assertStatus(422)->assertJsonValidationErrors('staff_profile_id');
    }

    public function test_inactive_plan_cannot_be_assigned(): void
    {
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'active' => false]);

        $this->actingAsApi($this->userWithRole('Manager'))->apiJson('POST', '/memberships', [
            'client_id' => $this->client()->id, 'plan_id' => $plan->id,
        ])->assertStatus(422);
    }

    public function test_expiring_endpoint_returns_only_memberships_inside_the_window(): void
    {
        $manager = $this->userWithRole('Manager');
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id]);
        $soon = ClientMembership::factory()->create([
            'tenant_id' => $this->tenant->id, 'client_id' => $this->client()->id, 'membership_plan_id' => $plan->id,
            'starts_on' => now()->subYear()->toDateString(), 'ends_on' => now()->addDays(5)->toDateString(),
        ]);
        ClientMembership::factory()->create([
            'tenant_id' => $this->tenant->id, 'client_id' => $this->client()->id, 'membership_plan_id' => $plan->id,
            'starts_on' => now()->subYear()->toDateString(), 'ends_on' => now()->addDays(60)->toDateString(),
        ]);

        $response = $this->actingAsApi($manager)->apiJson('GET', '/memberships/expiring?days=10');

        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $soon->id);
    }

    public function test_front_desk_gets_403_on_memberships_api(): void
    {
        $this->actingAsApi($this->userWithRole('FrontDesk'))->apiJson('GET', '/memberships')->assertForbidden();
    }

    public function test_billing_clients_endpoint_includes_membership_summary(): void
    {
        $owner = $this->userWithRole('Owner');
        $client = $this->client();
        $plan = MembershipPlan::factory()->create(['tenant_id' => $this->tenant->id, 'discount_percent' => 20, 'applies_to_products' => true]);
        ClientMembership::factory()->create([
            'tenant_id' => $this->tenant->id, 'client_id' => $client->id, 'membership_plan_id' => $plan->id,
            'starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonth()->toDateString(),
        ]);

        $response = $this->actingAsApi($owner)->apiJson('GET', '/billing/clients?q='.$client->phone);

        $response->assertOk()
            ->assertJsonPath('data.0.membership.active', true)
            ->assertJsonPath('data.0.membership.discount_percent', 20)
            ->assertJsonPath('data.0.membership.applies_to_products', true)
            ->assertJsonPath('data.0.membership.stackable', false);
    }

    public function test_billing_clients_endpoint_has_null_membership_without_one(): void
    {
        $client = $this->client();

        $this->actingAsApi($this->userWithRole('Owner'))->apiJson('GET', '/billing/clients?q='.$client->phone)
            ->assertOk()->assertJsonPath('data.0.membership', null);
    }
}
