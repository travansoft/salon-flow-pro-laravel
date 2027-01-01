<?php

namespace Tests\Integration\Api\Bridal;

use App\Models\BridalEngagement;
use App\Models\StaffProfile;
use App\Services\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class BridalDatabaseTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
    }

    private function engagement(): BridalEngagement
    {
        app(BranchContext::class)->set($this->branch);

        return BridalEngagement::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
    }

    public function test_created_engagement_is_stored_in_tenant_and_branch_with_client(): void
    {
        $this->actingAsApi($this->owner)->apiJson('POST', '/bridal-engagements', [
            'contact_number' => '9000000001',
            'bride_name' => 'Priya',
            'event_date' => now()->addWeek()->toDateString(),
            'venue_type' => 'home',
            'home_location' => 'Kochi',
            'ready_time' => '06:00',
            'total_amount' => 20000,
            'advance_amount' => 2000,
            'dress_type' => 'others',
        ])->assertCreated();

        $this->assertDatabaseHas('bridal_engagements', [
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'home_location' => 'Kochi',
            'status' => 'planned',
        ]);
        $this->assertDatabaseHas('clients', ['tenant_id' => $this->tenant->id, 'phone' => '9000000001', 'name' => 'Priya']);
    }

    public function test_event_bill_is_paid_and_linked_with_staff_credit(): void
    {
        $engagement = $this->engagement();
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAsApi($this->owner)->apiJson('POST', "/bridal-engagements/{$engagement->id}/bills", [
            'bill_date' => now()->toDateString(),
            'amount' => 8000,
            'payment_method' => 'upi',
            'staff' => [['staff_profile_id' => $staff->id, 'amount' => 3000]],
        ])->assertCreated();

        $this->assertDatabaseHas('bills', ['id' => $response->json('data.id'), 'bridal_engagement_id' => $engagement->id]);
        $this->assertDatabaseHas('bill_payments', ['bill_id' => $response->json('data.id'), 'method' => 'upi']);
    }

    public function test_attach_and_detach_existing_bill_updates_link(): void
    {
        $engagement = $this->engagement();
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $billId = $this->actingAsApi($this->owner)->apiJson('POST', "/bridal-engagements/{$engagement->id}/bills", [
            'bill_date' => now()->toDateString(),
            'amount' => 1000,
            'payment_method' => 'cash',
            'staff' => [['staff_profile_id' => $staff->id, 'amount' => 1000]],
        ])->json('data.id');

        $this->actingAsApi($this->owner)->apiJson('DELETE', "/bridal-engagements/{$engagement->id}/bills/{$billId}")->assertOk();
        $this->assertDatabaseHas('bills', ['id' => $billId, 'bridal_engagement_id' => null]);

        $this->actingAsApi($this->owner)->apiJson('POST', "/bridal-engagements/{$engagement->id}/bills/attach", ['bill_id' => $billId])->assertOk();
        $this->assertDatabaseHas('bills', ['id' => $billId, 'bridal_engagement_id' => $engagement->id]);
    }
}
