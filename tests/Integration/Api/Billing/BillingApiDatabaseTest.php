<?php

namespace Tests\Integration\Api\Billing;

use App\Models\Bill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class BillingApiDatabaseTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_split_payment_bill_persists_lines_and_each_payment(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff(1000);

        $billId = $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id, 'quantity' => 2]],
            'discount_amount' => 100,
            'notes' => 'Regular',
            'payments' => [['method' => 'card', 'amount' => 900], ['method' => 'cash', 'amount' => 1000]],
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('bills', ['id' => $billId, 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'status' => 'paid', 'notes' => 'Regular', 'created_by' => $owner->id]);
        $this->assertDatabaseHas('bill_line_items', ['bill_id' => $billId, 'service_id' => $service->id, 'staff_profile_id' => $staff->id, 'quantity' => 2]);
        $this->assertDatabaseHas('bill_payments', ['bill_id' => $billId, 'method' => 'card', 'amount' => 900]);
        $this->assertDatabaseHas('bill_payments', ['bill_id' => $billId, 'method' => 'cash', 'amount' => 1000]);
    }

    public function test_cancel_marks_bill_void_and_writes_audit_row(): void
    {
        $owner = $this->userWithRole('Owner');
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);

        $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/cancel")->assertOk();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'status' => 'void']);
        $this->assertDatabaseHas('bill_audits', ['bill_id' => $bill->id, 'action' => 'cancelled', 'changed_by' => $owner->id]);
    }

    public function test_refund_row_is_recorded(): void
    {
        $owner = $this->userWithRole('Owner');
        $bill = Bill::factory()->paid()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 500]);

        $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/refund", ['amount' => 120, 'reason' => 'Allergy', 'method' => 'upi'])->assertOk();

        $this->assertDatabaseHas('bill_refunds', ['bill_id' => $bill->id, 'amount' => 120, 'method' => 'upi', 'reason' => 'Allergy']);
        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'amount_refunded' => 120]);
    }

    public function test_bills_of_other_tenants_are_not_reachable(): void
    {
        $owner = $this->userWithRole('Owner');
        $foreign = Bill::factory()->create();

        $this->actingAsApi($owner)->apiJson('GET', "/bills/{$foreign->id}")->assertNotFound();
    }
}
