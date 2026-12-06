<?php

namespace Tests\Feature\Payments;

use App\Enums\GatewayRefundStatus;
use App\Enums\GatewayTransactionStatus;
use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class PaymentTransactionsAdminTest extends TestCase
{
    use ActsAsSuperAdmin, PaysThroughPaytm, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSubscriber();
        $this->enablePaytm();
        $this->admin = PlatformAdmin::factory()->create();
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'super_admin');
    }

    private function successfulTransaction(array $overrides = []): GatewayTransaction
    {
        return GatewayTransaction::factory()->successful()->create([
            'tenant_id' => $this->tenant->id,
            'plan_id' => $this->growthPlanId(),
            'amount' => 1178.82,
            ...$overrides,
        ]);
    }

    public function test_list_shows_transactions_with_totals(): void
    {
        $this->successfulTransaction(['order_id' => 'SFPOK1']);
        GatewayTransaction::factory()->failed()->create(['tenant_id' => $this->tenant->id, 'order_id' => 'SFPFAIL1']);

        $this->asAdmin()->getFromSuperAdmin('/payment-transactions')
            ->assertOk()
            ->assertSee('SFPOK1')
            ->assertSee('SFPFAIL1')
            ->assertSee('1 successful of 2 attempts')
            ->assertSee($this->tenant->name);
    }

    public function test_list_filters_by_status_gateway_search_and_dates(): void
    {
        $this->successfulTransaction(['order_id' => 'SFPOK1']);
        GatewayTransaction::factory()->failed()->create(['tenant_id' => $this->tenant->id, 'order_id' => 'SFPFAIL1']);

        $this->asAdmin()->getFromSuperAdmin('/payment-transactions?status=failed')->assertSee('SFPFAIL1')->assertDontSee('SFPOK1');
        $this->asAdmin()->getFromSuperAdmin('/payment-transactions?search=SFPOK')->assertSee('SFPOK1')->assertDontSee('SFPFAIL1');
        $this->asAdmin()->getFromSuperAdmin('/payment-transactions?gateway=paytm&search='.$this->tenant->name)->assertSee('SFPOK1');
        $this->asAdmin()->getFromSuperAdmin('/payment-transactions?from='.now()->addDay()->toDateString())->assertDontSee('SFPOK1');
        $this->asAdmin()->getFromSuperAdmin('/payment-transactions?to='.now()->subDay()->toDateString())->assertDontSee('SFPOK1');
    }

    public function test_list_ignores_unknown_filter_values(): void
    {
        $this->successfulTransaction(['order_id' => 'SFPOK1']);

        $this->asAdmin()->getFromSuperAdmin('/payment-transactions?status=bogus&gateway=stripe')->assertOk()->assertSee('SFPOK1');
    }

    public function test_detail_page_shows_gateway_fields_refunds_and_raw_response(): void
    {
        $transaction = $this->successfulTransaction(['raw_response' => ['body' => ['txnId' => 'RAWTXN']]]);
        GatewayRefund::factory()->create(['gateway_transaction_id' => $transaction->id, 'amount' => 50, 'ref_id' => 'RFSHOWN1']);

        $this->asAdmin()->getFromSuperAdmin("/payment-transactions/{$transaction->id}")
            ->assertOk()
            ->assertSee($transaction->order_id)
            ->assertSee($transaction->gateway_txn_id)
            ->assertSee('RFSHOWN1')
            ->assertSee('RAWTXN')
            ->assertSee('Refresh status');
    }

    public function test_refresh_pulls_the_latest_status_and_credits_a_paid_order(): void
    {
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refresh")
            ->assertRedirect($this->superAdminUrl("/payment-transactions/{$transaction->id}"))
            ->assertSessionHas('status', 'Status refreshed: Success.');

        $transaction->refresh();
        $this->assertSame(GatewayTransactionStatus::Success, $transaction->status);
        $this->assertNotNull($transaction->last_checked_at);
        $this->assertNotNull($transaction->subscription_payment_id);
    }

    public function test_refresh_reports_a_gateway_outage_without_changing_the_record(): void
    {
        $transaction = $this->pendingTransaction();
        Http::fake(['*' => Http::response('down', 502)]);

        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refresh")->assertSessionHasErrors('payment_transaction');

        $this->assertSame(GatewayTransactionStatus::Pending, $transaction->refresh()->status);
    }

    public function test_full_refund_is_sent_to_paytm_and_recorded(): void
    {
        $transaction = $this->successfulTransaction();
        Http::fake(['*/refund/apply*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'TXN_SUCCESS', 'resultMsg' => 'Refund Successful'], 'refundId' => 'PAYTMRFD1']])]);

        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '1178.82', 'reason' => 'Duplicate payment'])
            ->assertRedirect($this->superAdminUrl("/payment-transactions/{$transaction->id}"))
            ->assertSessionHas('status', 'Refund Refunded.');

        $refund = GatewayRefund::query()->firstOrFail();
        $this->assertSame(GatewayRefundStatus::Success, $refund->status);
        $this->assertSame('PAYTMRFD1', $refund->gateway_refund_id);
        $this->assertSame($this->admin->id, $refund->initiated_by);
        $this->assertSame('1178.82', $transaction->refresh()->refunded_amount);
        $this->assertDatabaseHas('super_admin_activity_logs', ['action' => 'gateway_refund.requested']);
    }

    public function test_partial_refunds_add_up_and_cannot_exceed_the_payment(): void
    {
        $transaction = $this->successfulTransaction(['amount' => 1000]);
        Http::fake(['*/refund/apply*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'PENDING'], 'refundId' => 'R']])]);

        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '600']);
        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '500'])->assertSessionHasErrors('payment_transaction');
        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '400'])->assertSessionHas('status');

        $this->assertSame('1000.00', $transaction->refresh()->refunded_amount);
        $this->assertSame(2, GatewayRefund::query()->count());
    }

    public function test_refund_of_an_unpaid_transaction_is_refused(): void
    {
        $transaction = $this->pendingTransaction();
        Http::fake();

        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '10'])->assertSessionHasErrors('payment_transaction');

        Http::assertNothingSent();
        $this->assertSame(0, GatewayRefund::query()->count());
    }

    public function test_refund_validation_requires_a_positive_amount(): void
    {
        $transaction = $this->successfulTransaction();

        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", [])->assertSessionHasErrors('amount');
        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '0'])->assertSessionHasErrors('amount');
        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '-5'])->assertSessionHasErrors('amount');
    }

    public function test_refund_gateway_outage_keeps_the_refund_pending_and_tells_the_admin(): void
    {
        $transaction = $this->successfulTransaction();
        Http::fake(['*' => Http::response('down', 502)]);

        $this->asAdmin()->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '100'])->assertSessionHasErrors('payment_transaction');

        $this->assertSame(GatewayRefundStatus::Pending, GatewayRefund::query()->firstOrFail()->status);
    }

    public function test_missing_transaction_is_not_found(): void
    {
        $this->asAdmin()->getFromSuperAdmin('/payment-transactions/999999')->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $transaction = $this->successfulTransaction();

        $this->getFromSuperAdmin('/payment-transactions')->assertRedirect($this->superAdminUrl('/login'));
        $this->getFromSuperAdmin("/payment-transactions/{$transaction->id}")->assertRedirect($this->superAdminUrl('/login'));
        $this->postToSuperAdmin("/payment-transactions/{$transaction->id}/refund", ['amount' => '1'])->assertRedirect($this->superAdminUrl('/login'));
        $this->postToSuperAdmin("/payment-transactions/{$transaction->id}/refresh")->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_tenant_host_cannot_reach_the_transaction_list(): void
    {
        $this->getFromTenant('/payment-transactions')->assertNotFound();
        $this->get($this->tenantUrl('/admin/payment-transactions'))->assertNotFound();
        $this->assertNotNull(Tenant::query()->find($this->tenant->id));
    }
}
