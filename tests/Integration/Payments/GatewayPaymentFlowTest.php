<?php

namespace Tests\Integration\Payments;

use App\Enums\GatewayRefundStatus;
use App\Enums\GatewayTransactionStatus;
use App\Enums\SubscriptionStatus;
use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Payments\GatewayPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class GatewayPaymentFlowTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    private GatewayPaymentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->setUpSubscriber();
        $this->enablePaytm();
        $this->service = app(GatewayPaymentService::class);
    }

    private User $owner;

    public function test_paid_monthly_order_activates_the_tenant_and_records_the_payment(): void
    {
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS', txnId: 'PAYTMTXN1');

        $result = $this->service->refreshStatus($transaction);

        $tenant = $this->tenant->refresh();
        $this->assertSame(SubscriptionStatus::Active, $tenant->subscription_status);
        $this->assertTrue($tenant->subscription_ends_at->isSameDay(now()->addMonthNoOverflow()));
        $this->assertDatabaseHas('subscription_payments', [
            'tenant_id' => $this->tenant->id,
            'method' => 'paytm',
            'reference' => 'PAYTMTXN1',
            'gateway_payment_id' => 'PAYTMTXN1',
            'amount' => 1178.82,
            'gst_amount' => 179.82,
        ]);
        $this->assertSame('PAYTMTXN1', $result->gateway_txn_id);
        $this->assertSame('987654321', $result->bank_txn_id);
        $this->assertSame('UPI', $result->payment_mode);
        $this->assertNotNull($result->paid_at);
        $this->assertSame($result->subscription_payment_id, SubscriptionPayment::query()->value('id'));
    }

    public function test_paid_yearly_order_extends_validity_by_twelve_months(): void
    {
        $transaction = $this->pendingTransaction(['period' => 'yearly', 'months' => 12, 'amount' => 11788.20, 'gst_amount' => 1798.20]);
        $this->fakePaytmStatus('TXN_SUCCESS', '11788.20');

        $this->service->refreshStatus($transaction);

        $this->assertTrue($this->tenant->refresh()->subscription_ends_at->isSameDay(now()->addYear()));
    }

    public function test_paying_while_valid_extends_from_the_current_end_date(): void
    {
        $this->tenant->update(['subscription_status' => SubscriptionStatus::Active, 'subscription_ends_at' => now()->addDays(10)->endOfDay()]);
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->service->refreshStatus($transaction);

        $this->assertTrue($this->tenant->refresh()->subscription_ends_at->isSameDay(now()->addDays(10)->addMonthNoOverflow()));
    }

    public function test_failed_order_leaves_the_tenant_untouched(): void
    {
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_FAILURE');

        $result = $this->service->refreshStatus($transaction);

        $this->assertSame(GatewayTransactionStatus::Failed, $result->status);
        $this->assertSame(SubscriptionStatus::Locked, $this->tenant->refresh()->subscription_status);
        $this->assertDatabaseCount('subscription_payments', 0);
    }

    public function test_a_failed_attempt_that_is_later_paid_is_credited(): void
    {
        $transaction = $this->pendingTransaction();
        Http::fake(['*/v3/order/status*' => Http::sequence()
            ->push(['body' => ['resultInfo' => ['resultStatus' => 'TXN_FAILURE'], 'txnAmount' => '1178.82']])
            ->push(['body' => ['resultInfo' => ['resultStatus' => 'TXN_SUCCESS'], 'txnAmount' => '1178.82']])]);

        $failed = $this->service->refreshStatus($transaction);
        $this->assertSame(GatewayTransactionStatus::Failed, $failed->status);

        $result = $this->service->refreshStatus($transaction->refresh());

        $this->assertSame(GatewayTransactionStatus::Success, $result->status);
        $this->assertDatabaseCount('subscription_payments', 1);
    }

    public function test_unknown_status_keeps_the_current_status_but_records_the_check(): void
    {
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('NO_RECORD_FOUND');

        $result = $this->service->refreshStatus($transaction);

        $this->assertSame(GatewayTransactionStatus::Pending, $result->status);
        $this->assertNotNull($result->last_checked_at);
    }

    public function test_pending_refund_is_resolved_when_the_status_is_refreshed(): void
    {
        $transaction = GatewayTransaction::factory()->successful()->create(['tenant_id' => $this->tenant->id, 'amount' => 1178.82]);
        $refund = GatewayRefund::factory()->create(['gateway_transaction_id' => $transaction->id, 'amount' => 200, 'status' => GatewayRefundStatus::Pending]);
        Http::fake([
            '*/v3/order/status*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'TXN_SUCCESS'], 'txnAmount' => '1178.82']]),
            '*/v2/refund/status*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'TXN_SUCCESS', 'resultMsg' => 'Refund Successful'], 'refundId' => 'RFD77']]),
        ]);

        $this->service->refreshStatus($transaction);

        $refund->refresh();
        $this->assertSame(GatewayRefundStatus::Success, $refund->status);
        $this->assertSame('RFD77', $refund->gateway_refund_id);
        $this->assertNotNull($refund->last_checked_at);
    }

    public function test_failed_refund_releases_the_reserved_amount(): void
    {
        $transaction = GatewayTransaction::factory()->successful()->create(['tenant_id' => $this->tenant->id, 'amount' => 500, 'refunded_amount' => 500]);
        GatewayRefund::factory()->create(['gateway_transaction_id' => $transaction->id, 'amount' => 500, 'status' => GatewayRefundStatus::Pending]);
        Http::fake([
            '*/v3/order/status*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'TXN_SUCCESS'], 'txnAmount' => '500.00']]),
            '*/v2/refund/status*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'TXN_FAILURE', 'resultMsg' => 'Refund failed']]]),
        ]);

        $result = $this->service->refreshStatus($transaction);

        $this->assertSame('0.00', $result->refunded_amount);
        $this->assertSame(500.0, (float) $result->refundable_amount);
    }

    public function test_refund_row_is_persisted_with_the_reference_sent_to_paytm(): void
    {
        $transaction = GatewayTransaction::factory()->successful()->create(['tenant_id' => $this->tenant->id, 'amount' => 1178.82]);
        Http::fake(['*/refund/apply*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'PENDING', 'resultMsg' => 'Accepted'], 'refundId' => 'RFD5']])]);

        $refund = $this->service->refund($transaction->load('tenant'), 300, 'Goodwill', null);

        $this->assertDatabaseHas('gateway_refunds', ['id' => $refund->id, 'tenant_id' => $this->tenant->id, 'status' => 'pending', 'reason' => 'Goodwill']);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/refund/apply') && $request['body']['refId'] === $refund->ref_id);
        $this->assertSame('300.00', $transaction->refresh()->refunded_amount);
    }

    public function test_every_transaction_belongs_to_its_tenant_and_cascades_on_delete(): void
    {
        $transaction = $this->pendingTransaction();
        GatewayRefund::factory()->create(['gateway_transaction_id' => $transaction->id]);

        $this->tenant->delete();

        $this->assertDatabaseMissing('gateway_transactions', ['id' => $transaction->id]);
        $this->assertDatabaseCount('gateway_refunds', 0);
    }
}
