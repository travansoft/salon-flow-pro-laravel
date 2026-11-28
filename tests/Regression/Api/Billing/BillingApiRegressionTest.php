<?php

namespace Tests\Regression\Api\Billing;

use App\Models\Bill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class BillingApiRegressionTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    public function test_split_payments_exceeding_the_total_no_longer_leave_an_orphan_bill(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff(500);

        $response = $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id]],
            'payments' => [['method' => 'cash', 'amount' => 400], ['method' => 'upi', 'amount' => 400]],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('bills', 0);
        $this->assertDatabaseCount('bill_payments', 0);
    }

    public function test_paying_more_than_the_balance_due_is_rejected(): void
    {
        $owner = $this->userWithRole('Owner');
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 500, 'amount_paid' => 300, 'status' => 'partial']);

        $response = $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/payments", ['payments' => [['method' => 'cash', 'amount' => 250]]]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'amount_paid' => 300, 'status' => 'partial']);
    }

    public function test_cancelled_bill_cannot_take_a_payment(): void
    {
        $owner = $this->userWithRole('Owner');
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'status' => 'void']);

        $response = $this->actingAsApi($owner)->apiJson('POST', "/bills/{$bill->id}/payments", ['payments' => [['method' => 'cash', 'amount' => 10]]]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('bill_payments', 0);
    }

    public function test_gst_inclusive_bill_total_equals_the_entered_price(): void
    {
        $this->tenant->update(['gst_inclusive' => true, 'default_gst_rate' => 18]);
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff(1180);

        $response = $this->actingAsApi($owner)->apiJson('POST', '/bills', [
            'items' => [['service_id' => $service->id, 'staff_profile_id' => $staff->id, 'quantity' => 3]],
        ]);

        $response->assertCreated()->assertJsonPath('data.total', 3540);
    }
}
