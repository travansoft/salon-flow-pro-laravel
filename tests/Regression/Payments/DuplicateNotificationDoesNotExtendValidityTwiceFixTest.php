<?php

namespace Tests\Regression\Payments;

use App\Models\SubscriptionPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class DuplicateNotificationDoesNotExtendValidityTwiceFixTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    /**
     * Bug guard: Paytm sends the browser callback and the webhook (and retries
     * the webhook), so one paid order arrives several times.
     */
    public function test_one_paid_order_is_credited_once_however_many_notifications_arrive(): void
    {
        $this->setUpSubscriber();
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');
        $payload = $this->paytmCallbackPayload($transaction);

        $this->postToTenant('/subscription/payment/paytm/callback', $payload);
        $endsAfterFirst = $this->tenant->refresh()->subscription_ends_at;
        $this->post('http://salonflow.test/payments/paytm/webhook', $payload);
        $this->post('http://salonflow.test/payments/paytm/webhook', $payload);
        $this->postToTenant('/subscription/payment/paytm/callback', $payload);

        $this->assertSame(1, SubscriptionPayment::query()->count());
        $this->assertTrue($endsAfterFirst->equalTo($this->tenant->refresh()->subscription_ends_at));
    }
}
