<?php

namespace Tests\Regression\Payments;

use App\Enums\GatewayTransactionStatus;
use App\Enums\SubscriptionStatus;
use App\Services\Payments\PaytmChecksum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class ForgedCallbackNeverCreditsFixTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    /**
     * Bug guard: the callback is a public, CSRF-exempt URL, so an attacker
     * posting a hand-made "TXN_SUCCESS" must never extend a subscription.
     */
    public function test_unsigned_or_wrongly_signed_success_posts_are_ignored_and_never_reach_the_gateway(): void
    {
        $this->setUpSubscriber();
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        Http::fake();

        $unsigned = ['ORDERID' => $transaction->order_id, 'STATUS' => 'TXN_SUCCESS', 'TXNAMOUNT' => (string) $transaction->amount];
        $wrongKey = [...$unsigned, 'CHECKSUMHASH' => (new PaytmChecksum)->generate($unsigned, 'AnotherKey1234567')];

        $this->postToTenant('/subscription/payment/paytm/callback', $unsigned)->assertStatus(400);
        $this->postToTenant('/subscription/payment/paytm/callback', $wrongKey)->assertStatus(400);
        $this->post('http://salonflow.test/payments/paytm/webhook', $wrongKey)->assertStatus(400);

        Http::assertNothingSent();
        $this->assertSame(GatewayTransactionStatus::Pending, $transaction->refresh()->status);
        $this->assertSame(SubscriptionStatus::Locked, $this->tenant->refresh()->subscription_status);
    }
}
