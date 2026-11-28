<?php

namespace Tests\Feature\Api\Billing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class BillDraftsApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'client_name' => 'Asha',
            'lines' => [['serviceId' => 1, 'description' => 'Haircut', 'priceInclusive' => 500, 'taxRate' => 18, 'quantity' => 2]],
        ];
    }

    public function test_draft_can_be_saved_listed_resumed_updated_and_discarded(): void
    {
        $owner = $this->userWithRole('Owner');

        $id = $this->actingAsApi($owner)->apiJson('POST', '/billing/drafts', $this->payload())
            ->assertCreated()->assertJsonPath('data.total', 1000)->json('data.id');

        $this->actingAsApi($owner)->apiJson('GET', '/billing/drafts')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAsApi($owner)->apiJson('GET', "/billing/drafts/{$id}")->assertOk()->assertJsonPath('data.payload.client_name', 'Asha');
        $this->actingAsApi($owner)->apiJson('PUT', "/billing/drafts/{$id}", [...$this->payload(), 'client_name' => 'Bina'])
            ->assertOk()->assertJsonPath('data.client_name', 'Bina');
        $this->actingAsApi($owner)->apiJson('DELETE', "/billing/drafts/{$id}")->assertOk();
        $this->actingAsApi($owner)->apiJson('GET', "/billing/drafts/{$id}")->assertNotFound();
    }

    public function test_empty_draft_is_rejected(): void
    {
        $owner = $this->userWithRole('Owner');

        $this->actingAsApi($owner)->apiJson('POST', '/billing/drafts', [])->assertStatus(422);
    }

    public function test_users_cannot_see_each_others_drafts(): void
    {
        $owner = $this->userWithRole('Owner');
        $frontDesk = $this->userWithRole('FrontDesk');
        $id = $this->actingAsApi($owner)->apiJson('POST', '/billing/drafts', $this->payload())->json('data.id');

        $this->actingAsApi($frontDesk)->apiJson('GET', "/billing/drafts/{$id}")->assertNotFound();
    }

    public function test_viewer_without_create_permission_gets_403(): void
    {
        $director = $this->userWithRole('Director');

        $this->actingAsApi($director)->apiJson('GET', '/billing/drafts')->assertForbidden();
    }

    public function test_settling_a_bill_discards_its_draft(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff();
        $id = $this->actingAsApi($owner)->apiJson('POST', '/billing/drafts', $this->payload())->json('data.id');

        $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'draft_id' => $id,
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
        ])->assertCreated();

        $this->assertDatabaseMissing('bill_drafts', ['id' => $id]);
    }
}
