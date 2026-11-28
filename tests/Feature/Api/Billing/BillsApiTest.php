<?php

namespace Tests\Feature\Api\Billing;

use App\Models\Bill;
use App\Models\BillLineItem;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class BillsApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_owner_can_create_bill_with_split_payments(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff(1000);

        $response = $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'client_id' => $this->client()->id,
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id, 'quantity' => 1]],
            'payments' => [['method' => 'cash', 'amount' => 400], ['method' => 'upi', 'amount' => 600]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.total', 1000)
            ->assertJsonCount(2, 'data.payments')
            ->assertJsonCount(1, 'data.items');
    }

    public function test_bill_without_payments_is_left_unpaid(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff();

        $response = $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
        ]);

        $response->assertCreated()->assertJsonPath('data.status', 'unpaid');
    }

    public function test_store_validates_items_and_payment_method(): void
    {
        $owner = $this->userWithRole('Owner');

        $response = $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [],
            'payments' => [['method' => 'bitcoin', 'amount' => 10]],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['items', 'payments.0.method']);
    }

    public function test_store_rejects_staff_not_eligible_for_service(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service] = $this->serviceWithStaff();
        [, $otherStaff] = $this->serviceWithStaff();

        $response = $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $otherStaff->id]],
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('items.0.staff_profile_id');
    }

    public function test_index_filters_by_status_and_search_with_summary(): void
    {
        $owner = $this->userWithRole('Owner');
        $client = $this->client();
        Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'client_id' => $client->id, 'total' => 500, 'amount_paid' => 500, 'status' => 'paid']);
        Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 300, 'status' => 'unpaid']);

        $paid = $this->actingAsApi($owner)->apiJson('GET', '/bills?status=paid');
        $search = $this->actingAsApi($owner)->apiJson('GET', '/bills?search='.urlencode($client->name));

        $paid->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('summary.total', 500);
        $search->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_show_returns_detail_with_gst_breakup_and_404_for_unknown(): void
    {
        $owner = $this->userWithRole('Owner');
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        BillLineItem::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'bill_id' => $bill->id]);

        $this->actingAsApi($owner)->apiJson('GET', "/bills/{$bill->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'invoice_number', 'items', 'payments', 'gst_breakup', 'balance_due', 'total_in_words']]);
        $this->actingAsApi($owner)->apiJson('GET', '/bills/999999')->assertNotFound();
    }

    public function test_receipt_returns_plain_text(): void
    {
        $owner = $this->userWithRole('Owner');
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);

        $response = $this->actingAsApi($owner)->apiJson('GET', "/bills/{$bill->id}/receipt");

        $response->assertOk();
        $this->assertStringContainsString('INVOICE', $response->json('data.text'));
    }

    public function test_record_payment_refund_and_cancel_flow(): void
    {
        $owner = $this->userWithRole('Owner');
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 500, 'status' => 'unpaid']);

        $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/payments", ['payments' => [['method' => 'cash', 'amount' => 200]]])
            ->assertOk()->assertJsonPath('data.status', 'partial')->assertJsonPath('data.balance_due', 300);
        $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/refund", ['amount' => 50, 'reason' => 'Unhappy'])
            ->assertOk()->assertJsonPath('data.amount_refunded', 50);
        $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/refund", ['amount' => 999, 'reason' => 'Too much'])
            ->assertStatus(422);
        $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/cancel")
            ->assertOk()->assertJsonPath('data.status', 'void');
        $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/cancel")->assertForbidden();
    }

    public function test_owner_can_backfill_an_old_bill_and_validation_rejects_future_dates(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff(500);
        $payload = [
            'bill_date' => now()->subDays(10)->toDateString(),
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id, 'description' => 'Haircut', 'unit_price' => 500]],
            'payment_method' => 'cash',
        ];

        $this->actingAsApi($owner)->apiJson('POST', '/bills/backfill', $payload)
            ->assertCreated()->assertJsonPath('data.status', 'paid');
        $this->actingAsApi($owner)->apiJson('POST', '/bills/backfill', [...$payload, 'bill_date' => now()->addDay()->toDateString()])
            ->assertStatus(422)->assertJsonValidationErrors('bill_date');
    }

    public function test_gst_correction_previews_and_validates(): void
    {
        $owner = $this->userWithRole('Owner');

        $preview = $this->actingAsApi($owner)->apiJson('POST', '/bills/gst-correction', [
            'from_rate' => 18, 'to_rate' => 5, 'from_date' => now()->subDay()->toDateString(), 'to_date' => now()->toDateString(),
        ]);
        $invalid = $this->actingAsApi($owner)->apiJson('POST', '/bills/gst-correction', ['from_rate' => 18, 'to_rate' => 18, 'from_date' => '2026-01-01', 'to_date' => '2026-01-02']);

        $preview->assertOk()->assertJsonPath('data.applied', false)->assertJsonStructure(['data' => ['bills', 'lines', 'preview', 'skipped']]);
        $invalid->assertStatus(422)->assertJsonValidationErrors('to_rate');
    }

    public function test_catalog_staff_and_clients_reference_data(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service] = $this->serviceWithStaff();
        Service::factory()->product()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Shampoo']);
        $client = $this->client();

        $catalog = $this->actingAsApi($owner)->apiJson('GET', '/billing/catalog');
        $staffList = $this->actingAsApi($owner)->apiJson('GET', '/billing/staff');
        $clients = $this->actingAsApi($owner)->apiJson('GET', '/billing/clients?q='.urlencode($client->name));

        $catalog->assertOk()->assertJsonStructure(['data' => ['gst_inclusive', 'default_gst_rate', 'categories' => [['name', 'type', 'items']]]]);
        $types = collect($catalog->json('data.categories'))->pluck('type')->all();
        $this->assertContains('product', $types);
        $this->assertContains('service', $types);
        $staffList->assertOk()->assertJsonPath('data.0.service_ids.0', $service->id);
        $clients->assertOk()->assertJsonPath('data.0.id', $client->id);
    }
}
