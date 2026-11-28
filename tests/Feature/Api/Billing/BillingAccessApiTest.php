<?php

namespace Tests\Feature\Api\Billing;

use App\Models\Bill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class BillingAccessApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_guest_without_token_gets_401(): void
    {
        $this->apiJson('GET', '/bills')->assertUnauthorized();
        $this->apiJson('POST', '/bills', [])->assertUnauthorized();
    }

    public function test_stylist_cannot_view_or_create_bills(): void
    {
        $stylist = $this->userWithRole('Stylist');

        $this->actingAsApi($stylist)->apiJson('GET', '/bills')->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('POST', '/bills', ['items' => [['description' => 'x', 'unit_price' => 1]]])->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('GET', '/billing/catalog')->assertForbidden();
    }

    public function test_director_can_view_but_not_create(): void
    {
        $director = $this->userWithRole('Director');
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);

        $this->actingAsApi($director)->apiJson('GET', "/bills/{$bill->id}")->assertOk();
        $this->actingAsApi($director)->apiJson('POST', "/bills/{$bill->id}/payments", ['payments' => [['method' => 'cash', 'amount' => 1]]])->assertForbidden();
    }

    public function test_front_desk_cannot_refund_cancel_backfill_or_correct_gst(): void
    {
        $frontDesk = $this->userWithRole('FrontDesk');
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'amount_paid' => 100]);

        $this->actingAsApi($frontDesk)->apiJson('POST', "/bills/{$bill->id}/refund", ['amount' => 10, 'reason' => 'x'])->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('POST', "/bills/{$bill->id}/cancel")->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('POST', '/bills/backfill', [])->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('POST', '/bills/gst-correction', [])->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('PUT', "/bills/{$bill->id}", [])->assertForbidden();
    }

    public function test_front_desk_can_list_bills_and_drafts(): void
    {
        $frontDesk = $this->userWithRole('FrontDesk');

        $this->actingAsApi($frontDesk)->apiJson('GET', '/bills')->assertOk();
        $this->actingAsApi($frontDesk)->apiJson('GET', '/billing/drafts')->assertOk();
    }
}
