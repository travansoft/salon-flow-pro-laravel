<?php

namespace Tests\Regression\Api\Bridal;

use App\Models\BridalEngagement;
use App\Models\StaffProfile;
use App\Services\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class BridalRulesFixTest extends TestCase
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

    public function test_bill_already_attached_to_another_event_can_no_longer_be_stolen(): void
    {
        $first = $this->engagement();
        $second = $this->engagement();
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $billId = $this->actingAsApi($this->owner)->apiJson('POST', "/bridal-engagements/{$first->id}/bills", [
            'bill_date' => now()->toDateString(), 'amount' => 500, 'payment_method' => 'cash',
            'staff' => [['staff_profile_id' => $staff->id, 'amount' => 500]],
        ])->json('data.id');

        $this->actingAsApi($this->owner)->apiJson('POST', "/bridal-engagements/{$second->id}/bills/attach", ['bill_id' => $billId])
            ->assertStatus(422);

        $this->assertDatabaseHas('bills', ['id' => $billId, 'bridal_engagement_id' => $first->id]);
    }

    public function test_advance_can_no_longer_exceed_total_amount(): void
    {
        $engagement = $this->engagement();

        $this->actingAsApi($this->owner)->apiJson('PUT', "/bridal-engagements/{$engagement->id}", [
            'contact_number' => '9000000002', 'bride_name' => 'Asha',
            'event_date' => now()->addWeek()->toDateString(), 'venue_type' => 'studio', 'ready_time' => '07:00',
            'total_amount' => 1000, 'advance_amount' => 5000, 'dress_type' => 'saree',
        ])->assertStatus(422)->assertJsonValidationErrors('advance_amount');
    }

    public function test_show_for_unknown_event_is_404_not_a_server_error_before_branch_is_resolved(): void
    {
        $this->actingAsApi($this->owner)->apiJson('GET', '/bridal-engagements/987654')->assertNotFound();
    }

    public function test_bill_staff_must_be_unique(): void
    {
        $engagement = $this->engagement();

        $this->actingAsApi($this->owner)->apiJson('POST', "/bridal-engagements/{$engagement->id}/bills", [
            'bill_date' => now()->toDateString(), 'amount' => 500, 'payment_method' => 'cash',
            'staff' => [['staff_profile_id' => 1, 'amount' => 10], ['staff_profile_id' => 1, 'amount' => 20]],
        ])->assertStatus(422);
    }
}
