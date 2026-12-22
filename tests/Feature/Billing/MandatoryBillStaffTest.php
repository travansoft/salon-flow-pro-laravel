<?php

namespace Tests\Feature\Billing;

use App\Models\Designation;
use App\Models\Service;
use App\Models\StaffProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesCombos;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class MandatoryBillStaffTest extends TestCase
{
    use ActsAsTenant, CreatesCombos, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    private function service(array $attributes = []): Service
    {
        return Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'price' => 500, ...$attributes]);
    }

    private function staff(array $attributes = []): StaffProfile
    {
        return StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, ...$attributes]);
    }

    public function test_bill_line_without_staff_is_rejected_with_a_readable_message(): void
    {
        $response = $this->actingAsApi($this->userWithRole('Owner'))->apiJson('POST', '/bills', [
            'items' => [['service_id' => $this->service()->id]],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('items.0.staff_profile_id');
        $this->assertStringContainsString('Staff is required for every line.', $response->json('errors')['items.0.staff_profile_id'][0]);
    }

    public function test_manual_line_without_staff_is_rejected(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'))->apiJson('POST', '/bills', [
            'items' => [['description' => 'Extra', 'unit_price' => 100]],
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.staff_profile_id');
    }

    public function test_any_staff_can_be_billed_for_an_unrestricted_service(): void
    {
        $response = $this->actingAsApi($this->userWithRole('Owner'))->apiJson('POST', '/bills', [
            'items' => [['service_id' => $this->service()->id, 'staff_profile_id' => $this->staff()->id]],
        ]);

        $response->assertCreated();
    }

    public function test_restricted_service_rejects_unmapped_staff_and_accepts_mapped_staff(): void
    {
        $owner = $this->userWithRole('Owner');
        $service = $this->service(['restrict_staff' => true]);
        $mapped = $this->staff();
        $service->staff()->attach($mapped->id);

        $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $this->staff()->id]],
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.staff_profile_id');

        $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $mapped->id]],
        ])->assertCreated();
    }

    public function test_combo_components_need_staff(): void
    {
        $owner = $this->userWithRole('Owner');
        $combo = $this->comboWith([300, 200]);
        $componentId = $combo->comboItems->first()->component_service_id;

        $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $combo->id, 'components' => [['service_id' => $componentId]]]],
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.components.0.staff_profile_id');
    }

    public function test_owner_profile_is_hidden_from_billing_staff_without_the_permission(): void
    {
        $this->staff(['is_owner' => true, 'name' => 'Salon']);
        $regular = $this->staff();

        $response = $this->actingAsApi($this->userWithRole('Manager'))->apiJson('GET', '/billing/staff');

        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $regular->id);
    }

    public function test_owner_role_sees_owner_profile_last_and_can_bill_with_it(): void
    {
        $ownerProfile = $this->staff(['is_owner' => true, 'name' => 'Salon']);
        $this->staff(['name' => 'Zara']);
        $user = $this->userWithRole('Owner');

        $response = $this->actingAsApi($user)->apiJson('GET', '/billing/staff');

        $response->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.id', $ownerProfile->id)
            ->assertJsonPath('data.1.is_owner', true);

        $this->actingAsApi($user)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $this->service()->id, 'staff_profile_id' => $ownerProfile->id]],
        ])->assertCreated();
    }

    public function test_manager_cannot_bill_against_the_owner_profile(): void
    {
        $ownerProfile = $this->staff(['is_owner' => true]);

        $this->actingAsApi($this->userWithRole('Manager'))->apiJson('POST', '/bills', [
            'items' => [['service_id' => $this->service()->id, 'staff_profile_id' => $ownerProfile->id]],
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.staff_profile_id');
    }

    public function test_billing_staff_only_lists_restricted_services_per_staff(): void
    {
        $restricted = $this->service(['restrict_staff' => true]);
        $open = $this->service();
        $staff = $this->staff();
        $restricted->staff()->attach($staff->id);
        $open->staff()->attach($staff->id);

        $response = $this->actingAsApi($this->userWithRole('Owner'))->apiJson('GET', '/billing/staff');

        $this->assertSame([$restricted->id], $response->json('data.0.service_ids'));
    }

    public function test_catalog_exposes_restrict_staff_flag(): void
    {
        $this->service(['restrict_staff' => true]);

        $response = $this->actingAsApi($this->userWithRole('Owner'))->apiJson('GET', '/billing/catalog');

        $this->assertTrue($response->json('data.categories.0.items.0.restrict_staff'));
    }

    public function test_manager_cannot_flag_an_owner_profile_on_staff(): void
    {
        $response = $this->actingAs($this->userWithRole('Manager'))->postToTenant('/staff', [
            'name' => 'Salon', 'designation_id' => Designation::factory()->create(['tenant_id' => $this->tenant->id])->id,
            'is_owner' => '1',
        ]);

        $response->assertSessionHasErrors('is_owner');
    }
}
