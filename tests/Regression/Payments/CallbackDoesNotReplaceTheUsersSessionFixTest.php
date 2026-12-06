<?php

namespace Tests\Regression\Payments;

use App\Enums\GatewayTransactionStatus;
use App\Models\GatewayTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class CallbackDoesNotReplaceTheUsersSessionFixTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    /**
     * Bug: Paytm returns the customer with a cross-site POST. The callback
     * started a fresh session and set its cookie, replacing the logged-in
     * user's cookie, so they landed on the login page after paying.
     */
    public function test_callback_sets_no_cookies_and_returns_a_same_site_hop_page(): void
    {
        $this->setUpSubscriber();
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $response = $this->postToTenant('/subscription/payment/paytm/callback', $this->paytmCallbackPayload($transaction));

        $response->assertOk()->assertSee('window.location.replace', false);
        $this->assertSame([], $response->headers->getCookies());
        $this->assertSame(GatewayTransactionStatus::Success, $transaction->refresh()->status);
        $this->assertSame(1, GatewayTransaction::query()->count());
    }
}
