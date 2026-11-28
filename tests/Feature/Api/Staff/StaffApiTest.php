<?php

namespace Tests\Feature\Api\Staff;

use App\Models\Designation;
use App\Models\Service;
use App\Models\StaffLeaveRequest;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class StaffApiTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
    }

    public function test_guest_gets_unauthorized(): void
    {
        $this->apiJson('GET', '/staff')->assertUnauthorized();
    }

    public function test_owner_lists_active_staff_only(): void
    {
        StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id, 'name' => 'Asha']);
        StaffProfile::factory()->withoutLogin()->inactive()->create(['tenant_id' => $this->tenant->id, 'name' => 'Gone']);
        StaffProfile::factory()->withoutLogin()->create(['name' => 'Other Tenant']);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/staff')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Asha')
            ->assertJsonPath('data.0.has_login', false);
    }

    public function test_owner_creates_staff_with_login_roles_and_services(): void
    {
        $designation = Designation::factory()->create(['tenant_id' => $this->tenant->id]);
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $response = $this->apiJson('POST', '/staff', [
            'name' => 'Rizwan',
            'phone' => '9999999999',
            'designation_id' => $designation->id,
            'create_login' => true,
            'username' => 'rizwan',
            'password' => 'password123',
            'roles' => ['Stylist'],
            'branch_ids' => [$this->branch->id],
            'service_ids' => [$service->id],
            'base_salary' => 15000,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.username', 'rizwan')
            ->assertJsonPath('data.login_enabled', true)
            ->assertJsonPath('data.roles.0', 'Stylist')
            ->assertJsonPath('data.base_salary', 15000)
            ->assertJsonPath('data.services.0.id', $service->id);
    }

    public function test_store_requires_credentials_when_creating_login(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/staff', ['name' => 'X', 'create_login' => true])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username', 'password']);
    }

    public function test_show_update_and_destroy_staff(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', "/staff/{$staff->id}")->assertOk()->assertJsonPath('data.id', $staff->id);
        $this->apiJson('PUT', "/staff/{$staff->id}", ['name' => 'Renamed', 'phone' => '123'])->assertOk()->assertJsonPath('data.name', 'Renamed');
        $this->apiJson('DELETE', "/staff/{$staff->id}")->assertOk();

        $this->assertSoftDeleted('staff_profiles', ['id' => $staff->id]);
    }

    public function test_show_returns_404_for_another_tenants_staff(): void
    {
        $other = StaffProfile::factory()->withoutLogin()->create();
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', "/staff/{$other->id}")->assertNotFound();
    }

    public function test_login_can_be_disabled_and_enabled(): void
    {
        $user = User::factory()->for($this->tenant)->create();
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'user_id' => $user->id, 'name' => $user->name]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('PUT', "/staff/{$staff->id}/login/disable")->assertOk()->assertJsonPath('data.login_enabled', false);
        $this->assertNotNull($user->refresh()->disabled_at);

        $this->apiJson('PUT', "/staff/{$staff->id}/login/enable")->assertOk()->assertJsonPath('data.login_enabled', true);
        $this->assertNull($user->refresh()->disabled_at);
    }

    public function test_disabling_login_for_staff_without_login_is_rejected(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('PUT', "/staff/{$staff->id}/login/disable")->assertStatus(422)->assertJsonValidationErrors('login');
    }

    public function test_designations_crud(): void
    {
        $this->actingAsApi($this->userWithRole('Owner'));

        $id = $this->apiJson('POST', '/designations', ['name' => 'Colorist'])->assertCreated()->json('data.id');

        $this->apiJson('GET', '/designations')->assertOk()->assertJsonCount(1, 'data');
        $this->apiJson('PUT', "/designations/{$id}", ['name' => 'Senior Colorist'])->assertOk()->assertJsonPath('data.name', 'Senior Colorist');
        $this->apiJson('POST', '/designations', ['name' => 'Senior Colorist'])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->apiJson('DELETE', "/designations/{$id}")->assertOk();
    }

    public function test_leave_request_lifecycle(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $id = $this->apiJson('POST', '/staff/leave-requests', [
            'staff_profile_id' => $staff->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-03',
            'reason' => 'Trip',
        ])->assertCreated()->assertJsonPath('data.days', 3)->json('data.id');

        $this->apiJson('GET', '/staff/leave-requests')->assertOk()->assertJsonCount(1, 'data');
        $this->apiJson('PUT', "/staff/leave-requests/{$id}", ['status' => 'approved'])->assertOk()->assertJsonPath('data.status', 'approved');
        $this->apiJson('GET', '/staff/leave-requests')->assertJsonCount(0, 'data');
    }

    public function test_leave_request_validates_dates(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('POST', '/staff/leave-requests', [
            'staff_profile_id' => $staff->id,
            'start_date' => '2026-12-05',
            'end_date' => '2026-12-01',
        ])->assertStatus(422)->assertJsonValidationErrors('end_date');

        $this->apiJson('PUT', '/staff/leave-requests/999999', ['status' => 'approved'])->assertNotFound();
    }

    public function test_options_lists_reference_data(): void
    {
        Designation::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/staff/options')
            ->assertOk()
            ->assertJsonStructure(['designations', 'roles', 'services', 'branches', 'managers'])
            ->assertJsonCount(1, 'designations');
    }

    public function test_front_desk_can_view_but_not_modify_and_sees_no_sensitive_fields(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id, 'base_salary' => 20000]);
        $this->actingAsApi($this->userWithRole('FrontDesk'));

        $this->apiJson('GET', "/staff/{$staff->id}")->assertOk()->assertJsonMissingPath('data.base_salary');
        $this->apiJson('POST', '/staff', ['name' => 'X'])->assertForbidden();
        $this->apiJson('PUT', "/staff/{$staff->id}", ['name' => 'X'])->assertForbidden();
        $this->apiJson('DELETE', "/staff/{$staff->id}")->assertForbidden();
        $this->apiJson('PUT', "/staff/{$staff->id}/login/disable")->assertForbidden();
        $this->apiJson('GET', '/staff/options')->assertForbidden();
        $leave = StaffLeaveRequest::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'staff_profile_id' => $staff->id]);
        $this->apiJson('PUT', "/staff/leave-requests/{$leave->id}", ['status' => 'approved'])->assertForbidden();
    }

    public function test_stylist_without_staff_permission_is_forbidden(): void
    {
        $this->actingAsApi($this->userWithRole('Stylist'));

        $this->apiJson('GET', '/staff')->assertForbidden();
        $this->apiJson('GET', '/designations')->assertForbidden();
        $this->apiJson('GET', '/staff/leave-requests')->assertForbidden();
    }

    public function test_leave_request_of_pending_status_is_listed_before_decision(): void
    {
        StaffLeaveRequest::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'staff_profile_id' => StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id])->id]);
        $this->actingAsApi($this->userWithRole('Owner'));

        $this->apiJson('GET', '/staff/leave-requests')->assertJsonCount(1, 'data');
    }
}
