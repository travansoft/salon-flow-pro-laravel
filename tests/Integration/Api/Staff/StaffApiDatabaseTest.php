<?php

namespace Tests\Integration\Api\Staff;

use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\StaffShift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class StaffApiDatabaseTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
        $this->actingAsApi($this->userWithRole('Owner'));
    }

    public function test_staff_with_login_creates_user_role_branch_and_service_links(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);

        $staffId = $this->apiJson('POST', '/staff', [
            'name' => 'Meera',
            'create_login' => 1,
            'username' => 'meera',
            'password' => 'password123',
            'roles' => ['Stylist'],
            'branch_ids' => [$this->branch->id],
            'service_ids' => [$service->id],
        ])->assertCreated()->json('data.id');

        $user = User::query()->where('username', 'meera')->firstOrFail();

        $this->assertTrue($user->hasRole('Stylist'));
        $this->assertTrue($user->branches()->whereKey($this->branch->id)->exists());
        $this->assertDatabaseHas('staff_profiles', ['id' => $staffId, 'user_id' => $user->id, 'tenant_id' => $this->tenant->id]);
        $this->assertDatabaseHas('staff_service', ['staff_profile_id' => $staffId, 'service_id' => $service->id]);
        $this->assertNotSame('password123', $user->password);
    }

    public function test_staff_without_login_creates_no_user(): void
    {
        $before = User::query()->count();

        $this->apiJson('POST', '/staff', ['name' => 'Front helper'])->assertCreated()->assertJsonPath('data.has_login', false);

        $this->assertSame($before, User::query()->count());
    }

    public function test_duplicate_username_in_same_tenant_is_rejected(): void
    {
        User::factory()->for($this->tenant)->create(['username' => 'taken']);

        $this->apiJson('POST', '/staff', ['name' => 'X', 'create_login' => 1, 'username' => 'taken', 'password' => 'password123', 'branch_ids' => [$this->branch->id]])
            ->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_approving_leave_blocks_each_day_as_non_working_shift(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id]);

        $leaveId = $this->apiJson('POST', '/staff/leave-requests', [
            'staff_profile_id' => $staff->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
        ])->assertCreated()->json('data.id');

        $this->apiJson('PUT', "/staff/leave-requests/{$leaveId}", ['status' => 'approved', 'decision_note' => 'ok'])->assertOk();

        $this->assertDatabaseHas('staff_leave_requests', ['id' => $leaveId, 'status' => 'approved', 'decision_note' => 'ok']);
        $this->assertSame(3, StaffShift::query()->where('staff_profile_id', $staff->id)->where('is_working', false)->count());
    }

    public function test_rejecting_leave_does_not_block_shifts(): void
    {
        $staff = StaffProfile::factory()->withoutLogin()->create(['tenant_id' => $this->tenant->id]);
        $leaveId = $this->apiJson('POST', '/staff/leave-requests', [
            'staff_profile_id' => $staff->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
        ])->json('data.id');

        $this->apiJson('PUT', "/staff/leave-requests/{$leaveId}", ['status' => 'rejected'])->assertOk();

        $this->assertDatabaseHas('staff_leave_requests', ['id' => $leaveId, 'status' => 'rejected']);
        $this->assertSame(0, StaffShift::query()->where('staff_profile_id', $staff->id)->count());
    }

    public function test_designation_is_written_for_tenant(): void
    {
        $id = $this->apiJson('POST', '/designations', ['name' => 'Nail Artist'])->json('data.id');

        $this->assertDatabaseHas('designations', ['id' => $id, 'tenant_id' => $this->tenant->id, 'name' => 'Nail Artist']);
    }
}
