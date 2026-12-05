<?php

namespace Tests\Regression\Payments;

use App\Enums\GatewayTransactionStatus;
use App\Enums\SubscriptionStatus;
use App\Services\Payments\GatewayPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class AmountMismatchIsNeverCreditedFixTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    /**
     * Bug guard: a gateway success for a different amount than the order must
     * not buy a full subscription period.
     */
    public function test_success_for_a_smaller_amount_is_not_credited(): void
    {
        $this->setUpSubscriber();
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS', '1.00');

        $result = app(GatewayPaymentService::class)->refreshStatus($transaction);

        $this->assertSame(GatewayTransactionStatus::Failed, $result->status);
        $this->assertStringContainsString('Amount mismatch', (string) $result->response_message);
        $this->assertSame(SubscriptionStatus::Locked, $this->tenant->refresh()->subscription_status);
        $this->assertDatabaseCount('subscription_payments', 0);
    }
}
