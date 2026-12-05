<?php

namespace Tests\Regression\Payments;

use App\Enums\GatewayTransactionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class CallbackRouteParameterIsNotShiftedBySubdomainFixTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    /**
     * Bug guard: tenant routes carry a leading {subdomain} parameter, so a
     * positional controller argument received the subdomain instead of the
     * gateway code and every callback came back as "unknown gateway".
     */
    public function test_callback_resolves_the_gateway_code_on_a_tenant_subdomain(): void
    {
        $this->setUpSubscriber();
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->postToTenant('/subscription/payment/paytm/callback', $this->paytmCallbackPayload($transaction))->assertRedirect();

        $this->assertSame(GatewayTransactionStatus::Success, $transaction->refresh()->status);
    }
}
