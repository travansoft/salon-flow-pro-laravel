<?php

namespace Tests\Feature\Payments;

use App\Enums\GatewayTransactionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    private const Url = 'http://salonflow.test/payments/paytm/webhook';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpSubscriber();
        $this->enablePaytm();
    }

    public function test_signed_webhook_credits_the_payment_without_a_csrf_token(): void
    {
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->post(self::Url, $this->paytmCallbackPayload($transaction))->assertOk()->assertJson(['message' => 'OK']);

        $this->assertSame(GatewayTransactionStatus::Success, $transaction->refresh()->status);
        $this->assertDatabaseCount('subscription_payments', 1);
    }

    public function test_json_webhook_body_is_accepted(): void
    {
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->postJson(self::Url, $this->paytmCallbackPayload($transaction))->assertOk();

        $this->assertSame(GatewayTransactionStatus::Success, $transaction->refresh()->status);
    }

    public function test_failed_payment_webhook_marks_the_transaction_failed(): void
    {
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_FAILURE');

        $this->post(self::Url, $this->paytmCallbackPayload($transaction, 'TXN_FAILURE'))->assertOk();

        $this->assertSame(GatewayTransactionStatus::Failed, $transaction->refresh()->status);
        $this->assertDatabaseCount('subscription_payments', 0);
    }

    public function test_webhook_with_a_bad_signature_is_rejected(): void
    {
        $transaction = $this->pendingTransaction();
        $payload = $this->paytmCallbackPayload($transaction);
        $payload['CHECKSUMHASH'] = 'forged';

        $this->post(self::Url, $payload)->assertStatus(400);
        $this->assertSame(GatewayTransactionStatus::Pending, $transaction->refresh()->status);
    }

    public function test_webhook_for_an_unknown_order_is_rejected(): void
    {
        $payload = $this->signed(['ORDERID' => 'NOSUCHORDER', 'STATUS' => 'TXN_SUCCESS', 'TXNAMOUNT' => '1.00']);

        $this->post(self::Url, $payload)->assertStatus(400);
    }

    public function test_webhook_for_an_unknown_gateway_is_rejected(): void
    {
        $this->post('http://salonflow.test/payments/stripe/webhook', ['ORDERID' => 'X'])->assertStatus(400);
    }

    public function test_webhook_asks_paytm_to_retry_when_the_status_api_is_down(): void
    {
        $transaction = $this->pendingTransaction();
        Http::fake(['*' => Http::response('down', 503)]);

        $this->post(self::Url, $this->paytmCallbackPayload($transaction))->assertStatus(503);
    }

    public function test_webhook_does_not_trust_the_posted_status_over_the_status_api(): void
    {
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('PENDING');

        $this->post(self::Url, $this->paytmCallbackPayload($transaction, 'TXN_SUCCESS'))->assertOk();

        $this->assertSame(GatewayTransactionStatus::Pending, $transaction->refresh()->status);
        $this->assertDatabaseCount('subscription_payments', 0);
    }
}
