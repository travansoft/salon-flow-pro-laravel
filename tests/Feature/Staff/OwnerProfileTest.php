<?php

namespace Tests\Feature\Staff;

use App\Models\Designation;
use App\Models\StaffProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class OwnerProfileTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_only_owner_role_holds_the_assign_owner_permission_by_default(): void
    {
        $this->assertTrue($this->userWithRole('Owner')->can('billing.assignOwner'));
        $this->assertFalse($this->userWithRole('Manager')->can('billing.assignOwner'));
        $this->assertFalse($this->userWithRole('FrontDesk')->can('billing.assignOwner'));
    }

    public function test_owner_role_can_create_an_owner_profile(): void
    {
        $designation = Designation::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->userWithRole('Owner'))->postToTenant('/staff', [
            'name' => 'Mejora', 'designation_id' => $designation->id, 'is_owner' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('staff_profiles', ['name' => 'Mejora', 'is_owner' => true]);
    }

    public function test_owner_profile_is_hidden_from_the_staff_list_for_managers(): void
    {
        StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id, 'name' => 'HiddenOwnerCredit', 'is_owner' => true]);

        $this->actingAs($this->userWithRole('Manager'))->getFromTenant('/staff')->assertOk()->assertDontSee('HiddenOwnerCredit');
        $this->actingAs($this->userWithRole('Owner'))->getFromTenant('/staff')->assertOk()->assertSee('HiddenOwnerCredit');
    }
}
