<?php

namespace Tests\Feature\Staff;

use App\Models\Service;
use App\Models\StaffProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class ServiceStaffRestrictionTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
        $this->withSession(['current_branch_id' => $this->branch->id]);
    }

    public function test_staff_create_form_no_longer_lists_services(): void
    {
        Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Keratin Special']);

        $response = $this->actingAs($this->userWithRole('Manager'))->getFromTenant('/staff/create');

        $response->assertOk()->assertDontSee('Keratin Special')->assertDontSee('service_ids[]', false);
    }

    public function test_service_form_offers_restrict_switch_with_select_all_and_clear(): void
    {
        $response = $this->actingAs($this->userWithRole('Manager'))->getFromTenant('/services/create');

        $response->assertOk()->assertSee('Restrict to specific staff')->assertSee('Select all')->assertSee('Clear');
    }

    public function test_service_created_with_restriction_stores_flag_and_staff(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->userWithRole('Manager'))->postToTenant('/services', [
            'name' => 'Bridal Makeup', 'price' => 5000, 'duration_minutes' => 60,
            'restrict_staff' => '1', 'staff_ids' => [$staff->id],
        ]);

        $response->assertRedirect();
        $service = Service::query()->where('name', 'Bridal Makeup')->firstOrFail();
        $this->assertTrue($service->restrict_staff);
        $this->assertTrue($service->staff->contains($staff));
    }

    public function test_service_created_without_restriction_ignores_submitted_staff(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAs($this->userWithRole('Manager'))->postToTenant('/services', [
            'name' => 'Haircut', 'price' => 300, 'duration_minutes' => 30,
            'restrict_staff' => '0', 'staff_ids' => [$staff->id],
        ])->assertRedirect();

        $service = Service::query()->where('name', 'Haircut')->firstOrFail();
        $this->assertFalse($service->restrict_staff);
        $this->assertCount(0, $service->staff);
    }

    public function test_turning_restriction_off_keeps_the_previous_selection(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'restrict_staff' => true]);
        $service->staff()->attach($staff->id);

        $this->actingAs($this->userWithRole('Manager'))->putToTenant("/services/{$service->id}", ['name' => $service->name, 'restrict_staff' => '0'])->assertRedirect();

        $this->assertFalse($service->fresh()->restrict_staff);
        $this->assertCount(1, $service->fresh()->staff);
    }

    public function test_api_services_payload_includes_restrict_staff_and_staff_ids(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $manager = $this->userWithRole('Manager');

        $created = $this->actingAsApi($manager)->apiJson('POST', '/services', [
            'name' => 'Spa', 'price' => 900, 'duration_minutes' => 45, 'restrict_staff' => true, 'staff_ids' => [$staff->id],
        ]);

        $created->assertCreated()->assertJsonPath('data.restrict_staff', true)->assertJsonPath('data.staff_ids.0', $staff->id);

        $id = $created->json('data.id');
        $this->actingAsApi($manager)->apiJson('PUT', "/services/{$id}", ['restrict_staff' => false])
            ->assertOk()->assertJsonPath('data.restrict_staff', false);
        $this->actingAsApi($manager)->apiJson('GET', '/services')->assertJsonPath('data.0.restrict_staff', false);
    }

    public function test_eligible_staff_endpoint_lists_everyone_for_unrestricted_service(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        StaffProfile::factory()->count(2)->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->userWithRole('FrontDesk'))->getFromTenant("/services/{$service->id}/eligible-staff");

        $response->assertOk()->assertJsonCount(2, 'staff');
    }

    public function test_eligible_staff_endpoint_filters_a_restricted_service(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'restrict_staff' => true]);
        $mapped = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $service->staff()->attach($mapped->id);

        $response = $this->actingAs($this->userWithRole('FrontDesk'))->getFromTenant("/services/{$service->id}/eligible-staff");

        $response->assertOk()->assertJsonCount(1, 'staff')->assertJsonPath('staff.0.id', $mapped->id);
    }
}
