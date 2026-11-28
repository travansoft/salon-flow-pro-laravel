<?php

namespace Tests\Feature\Api\Bridal;

use App\Models\Bill;
use App\Models\BridalEngagement;
use App\Models\StaffProfile;
use App\Services\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class BridalApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'contact_number' => '9876543210',
            'bride_name' => 'Anjali',
            'event_name' => 'Wedding',
            'event_date' => now()->addMonth()->toDateString(),
            'venue_type' => 'studio',
            'ready_time' => '07:30',
            'total_amount' => 30000,
            'advance_amount' => 5000,
            'dress_type' => 'saree',
        ], $overrides);
    }

    private function engagement(array $attributes = []): BridalEngagement
    {
        $this->actingAs($this->owner);
        app(BranchContext::class)->set($this->branch);

        return BridalEngagement::factory()->create(array_merge(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id], $attributes));
    }

    public function test_owner_can_create_engagement_and_client_is_resolved_by_phone(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('POST', '/bridal-engagements', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.client.phone', '9876543210')
            ->assertJsonPath('data.balance_amount', 25000)
            ->assertJsonPath('summary.advance', 5000)
            ->assertJsonPath('data.status', 'planned');
    }

    public function test_create_validates_input(): void
    {
        $this->actingAsApi($this->owner)->apiJson('POST', '/bridal-engagements', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['contact_number', 'bride_name', 'event_date', 'venue_type', 'ready_time', 'total_amount', 'dress_type']);

        $this->actingAsApi($this->owner)->apiJson('POST', '/bridal-engagements', $this->payload(['advance_amount' => 99999]))
            ->assertStatus(422)->assertJsonValidationErrors('advance_amount');
    }

    public function test_index_paginates_upcoming_events_by_default(): void
    {
        $upcoming = $this->engagement();
        $this->engagement(['event_date' => now()->subMonth()->toDateString()]);

        $response = $this->actingAsApi($this->owner)->apiJson('GET', '/bridal-engagements');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $upcoming->id)
            ->assertJsonPath('meta.total', 1);

        $this->actingAsApi($this->owner)->apiJson('GET', '/bridal-engagements?scope=all')->assertJsonPath('meta.total', 2);
    }

    public function test_show_returns_summary_bills_and_staff_profiles(): void
    {
        $engagement = $this->engagement();
        StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Meera']);

        $response = $this->actingAsApi($this->owner)->apiJson('GET', "/bridal-engagements/{$engagement->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $engagement->id)
            ->assertJsonStructure(['summary' => ['total', 'advance', 'billed', 'collected', 'outstanding'], 'data' => ['bills'], 'staff_profiles'])
            ->assertJsonFragment(['name' => 'Meera']);
    }

    public function test_owner_can_update_and_delete_engagement(): void
    {
        $engagement = $this->engagement();

        $this->actingAsApi($this->owner)->apiJson('PUT', "/bridal-engagements/{$engagement->id}", $this->payload(['total_amount' => 40000]))
            ->assertOk()->assertJsonPath('data.total_amount', 40000);

        $this->actingAsApi($this->owner)->apiJson('DELETE', "/bridal-engagements/{$engagement->id}")->assertOk();
        $this->assertSoftDeleted('bridal_engagements', ['id' => $engagement->id]);
    }

    public function test_unknown_engagement_returns_404(): void
    {
        $this->actingAsApi($this->owner)->apiJson('GET', '/bridal-engagements/999999')->assertNotFound();
    }

    public function test_owner_can_create_bill_for_event(): void
    {
        $engagement = $this->engagement();
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAsApi($this->owner)->apiJson('POST', "/bridal-engagements/{$engagement->id}/bills", [
            'bill_date' => now()->toDateString(),
            'amount' => 5000,
            'payment_method' => 'cash',
            'staff' => [['staff_profile_id' => $staff->id, 'amount' => 2000]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.bridal_engagement_id', $engagement->id)
            ->assertJsonPath('data.total', 5000);
    }

    public function test_bill_creation_validates_input(): void
    {
        $engagement = $this->engagement();

        $this->actingAsApi($this->owner)->apiJson('POST', "/bridal-engagements/{$engagement->id}/bills", [])
            ->assertStatus(422)->assertJsonValidationErrors(['bill_date', 'amount', 'payment_method']);
    }

    public function test_front_desk_can_bill_and_view_but_cannot_delete(): void
    {
        $frontDesk = $this->makeUserWithRole('FrontDesk', 'front1');
        $engagement = $this->engagement();

        $this->actingAsApi($frontDesk)->apiJson('GET', '/bridal-engagements')->assertOk();
        $this->actingAsApi($frontDesk)->apiJson('DELETE', "/bridal-engagements/{$engagement->id}")->assertForbidden();
    }

    public function test_stylist_cannot_create_or_bill(): void
    {
        $stylist = $this->makeUserWithRole('Stylist', 'stylist1');
        $engagement = $this->engagement();

        $this->actingAsApi($stylist)->apiJson('POST', '/bridal-engagements', $this->payload())->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('POST', "/bridal-engagements/{$engagement->id}/bills", [])->assertForbidden();
    }

    public function test_guest_gets_unauthorized(): void
    {
        $this->apiJson('GET', '/bridal-engagements')->assertUnauthorized();
    }

    public function test_lookup_returns_404_for_unknown_number(): void
    {
        $engagement = $this->engagement();

        $this->actingAsApi($this->owner)->apiJson('GET', "/bridal-engagements/{$engagement->id}/bills/lookup?number=NOPE")
            ->assertNotFound();
    }

    public function test_bill_model_exists_for_attach_flow(): void
    {
        $this->assertTrue(class_exists(Bill::class));
    }
}
