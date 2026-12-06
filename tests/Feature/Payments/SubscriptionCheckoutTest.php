<?php

namespace Tests\Feature\Payments;

use App\Enums\GatewayTransactionStatus;
use App\Models\GatewayTransaction;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\PaysThroughPaytm;
use Tests\TestCase;

class SubscriptionCheckoutTest extends TestCase
{
    use PaysThroughPaytm, RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->setUpSubscriber();
    }

    /** @return array<string, mixed> */
    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge(['plan_id' => $this->growthPlanId(), 'period' => 'monthly', 'gateway' => 'paytm'], $overrides);
    }

    public function test_plans_page_offers_pay_button_with_gst_total_when_a_gateway_is_on(): void
    {
        $this->enablePaytm();

        $this->actingAs($this->owner)->getFromTenant('/subscription/plans')
            ->assertOk()
            ->assertSee('Pay online')
            ->assertSee('1,178.82')
            ->assertSee('name="gateway" value="paytm"', false)
            ->assertDontSee('UTR')
            ->assertDontSee('Bank transfer');
    }

    public function test_plans_page_says_online_payment_is_unavailable_when_no_gateway_is_on(): void
    {
        $this->enablePaytm(false);

        $this->actingAs($this->owner)->getFromTenant('/subscription/plans')
            ->assertOk()
            ->assertSee('Online payment is not available right now')
            ->assertDontSee('name="gateway"', false);
    }

    public function test_gateway_without_credentials_is_not_offered_even_if_marked_on(): void
    {
        PaymentGateway::factory()->create(['code' => 'paytm', 'is_enabled' => true, 'credentials' => null]);

        $this->actingAs($this->owner)->getFromTenant('/subscription/plans')->assertSee('Online payment is not available right now');
    }

    public function test_selecting_a_plan_and_yearly_period_shows_the_yearly_total(): void
    {
        $this->enablePaytm();

        $this->actingAs($this->owner)->getFromTenant('/subscription/plans?plan=growth&period=yearly')
            ->assertOk()
            ->assertSee('Yearly (12 months)')
            ->assertSee('11,788.20')
            ->assertSee('name="period" value="yearly"', false);
    }

    public function test_checkout_creates_a_transaction_for_the_gst_inclusive_amount_and_opens_paytm(): void
    {
        $this->enablePaytm();
        $this->fakePaytmInitiate('tok-abc');

        $response = $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload());

        $transaction = GatewayTransaction::query()->firstOrFail();
        $response->assertOk()->assertSee('tok-abc')->assertSee($transaction->order_id)->assertSee('showPaymentPage', false)->assertDontSee('CheckoutJS', false);
        $this->assertSame($this->tenant->id, $transaction->tenant_id);
        $this->assertSame('1178.82', $transaction->amount);
        $this->assertSame(1, $transaction->months);
        $this->assertSame($this->owner->id, $transaction->initiated_by);
        $this->assertSame(GatewayTransactionStatus::Initiated, $transaction->status);
    }

    public function test_yearly_checkout_charges_twelve_months_with_gst(): void
    {
        $this->enablePaytm();
        $this->fakePaytmInitiate();

        $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload(['period' => 'yearly']));

        $transaction = GatewayTransaction::query()->firstOrFail();
        $this->assertSame('11788.20', $transaction->amount);
        $this->assertSame(12, $transaction->months);
    }

    public function test_checkout_tells_paytm_to_call_back_to_the_tenants_own_host(): void
    {
        $this->enablePaytm();
        $this->fakePaytmInitiate();

        $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload());

        Http::assertSent(fn ($request): bool => $request['body']['callbackUrl'] === 'http://mejora.salonflow.test/subscription/payment/paytm/callback');
    }

    public function test_checkout_is_rejected_when_the_gateway_is_off(): void
    {
        $this->enablePaytm(false);

        $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload())
            ->assertRedirect($this->tenantUrl('/subscription/plans'))
            ->assertSessionHas('error');
        $this->assertSame(0, GatewayTransaction::query()->count());
    }

    public function test_checkout_rejects_an_inactive_plan_and_bad_period(): void
    {
        $this->enablePaytm();
        $inactive = Plan::factory()->create(['is_active' => false]);

        $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload(['plan_id' => $inactive->id]))->assertSessionHasErrors('plan_id');
        $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload(['period' => 'weekly']))->assertSessionHasErrors('period');
        $this->assertSame(0, GatewayTransaction::query()->count());
    }

    public function test_gateway_failure_returns_to_the_page_with_an_error_and_marks_the_attempt_failed(): void
    {
        $this->enablePaytm();
        Http::fake(['*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'F', 'resultMsg' => 'Invalid MID']]])]);

        $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload())
            ->assertRedirect($this->tenantUrl('/subscription/plans'))
            ->assertSessionHas('error', 'Invalid MID');
        $this->assertSame(GatewayTransactionStatus::Failed, GatewayTransaction::query()->firstOrFail()->status);
    }

    public function test_a_locked_tenant_can_still_start_checkout(): void
    {
        $this->enablePaytm();
        $this->fakePaytmInitiate();

        $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload())->assertOk();
    }

    public function test_manager_cannot_view_or_start_checkout(): void
    {
        $this->enablePaytm();
        $manager = $this->userWithRole('Manager');

        $this->actingAs($manager)->getFromTenant('/subscription')->assertForbidden();
        $this->actingAs($manager)->postToTenant('/subscription/checkout', $this->checkoutPayload())->assertForbidden();
    }

    public function test_view_only_user_sees_the_page_without_a_pay_button(): void
    {
        $this->enablePaytm();
        $viewer = User::factory()->for($this->tenant)->create();
        $viewer->givePermissionTo('subscription.view');
        $this->assignToBranch($viewer);

        $this->actingAs($viewer)->getFromTenant('/subscription')->assertOk()->assertDontSee('name="gateway"', false);
        $this->actingAs($viewer)->postToTenant('/subscription/checkout', $this->checkoutPayload())->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_from_checkout(): void
    {
        $this->postToTenant('/subscription/checkout', $this->checkoutPayload())->assertRedirect();
        $this->assertGuest();
    }

    public function test_checkout_is_rate_limited(): void
    {
        $this->enablePaytm();
        $this->fakePaytmInitiate();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload());
        }

        $this->actingAs($this->owner)->postToTenant('/subscription/checkout', $this->checkoutPayload())->assertStatus(429);
    }

    public function test_callback_with_a_valid_signature_credits_the_payment_and_returns_to_the_page(): void
    {
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $response = $this->postToTenant('/subscription/payment/paytm/callback', $this->paytmCallbackPayload($transaction));

        $response->assertOk()->assertSee($this->tenantUrl("/subscription?txn={$transaction->order_id}"), false);
        $this->assertSame(GatewayTransactionStatus::Success, $transaction->refresh()->status);
        $this->assertDatabaseHas('subscription_payments', ['tenant_id' => $this->tenant->id, 'method' => 'paytm']);
        $this->assertTrue($this->tenant->refresh()->subscription_ends_at->isFuture());
    }

    public function test_callback_works_on_the_slug_path_too(): void
    {
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->post($this->bySlugUrl('/subscription/payment/paytm/callback'), $this->paytmCallbackPayload($transaction))->assertOk();

        $this->assertSame(GatewayTransactionStatus::Success, $transaction->refresh()->status);
    }

    public function test_callback_with_a_bad_signature_is_rejected(): void
    {
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        $payload = $this->paytmCallbackPayload($transaction);
        $payload['TXNAMOUNT'] = '1.00';

        $this->postToTenant('/subscription/payment/paytm/callback', $payload)->assertStatus(400);
        $this->assertSame(GatewayTransactionStatus::Pending, $transaction->refresh()->status);
    }

    public function test_callback_for_another_tenants_order_is_not_found(): void
    {
        $this->enablePaytm();
        $other = Tenant::factory()->create();
        $foreign = GatewayTransaction::factory()->pending()->create(['tenant_id' => $other->id, 'amount' => 1178.82]);
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->postToTenant('/subscription/payment/paytm/callback', $this->paytmCallbackPayload($foreign))->assertNotFound();
    }

    public function test_callback_shows_a_soft_message_when_the_status_api_is_unreachable(): void
    {
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        Http::fake(['*' => Http::response('down', 502)]);

        $this->postToTenant('/subscription/payment/paytm/callback', $this->paytmCallbackPayload($transaction))
            ->assertOk()
            ->assertSee('unconfirmed=1', false);
        $this->assertSame(GatewayTransactionStatus::Pending, $transaction->refresh()->status);
    }

    public function test_returned_page_shows_the_outcome_of_the_transaction(): void
    {
        $this->enablePaytm();
        $success = $this->pendingTransaction(['status' => GatewayTransactionStatus::Success]);
        $failed = $this->pendingTransaction(['status' => GatewayTransactionStatus::Failed, 'response_message' => 'Insufficient funds']);
        $waiting = $this->pendingTransaction();

        $this->actingAs($this->owner)->getFromTenant("/subscription?txn={$success->order_id}")->assertSee('received');
        $this->actingAs($this->owner)->getFromTenant("/subscription?txn={$failed->order_id}")->assertSee('Insufficient funds');
        $this->actingAs($this->owner)->getFromTenant("/subscription?txn={$waiting->order_id}")->assertSee('still being confirmed');
    }

    public function test_owner_can_check_the_status_of_a_pending_payment(): void
    {
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->actingAs($this->owner)->postToTenant("/subscription/transactions/{$transaction->id}/refresh")
            ->assertRedirect($this->tenantUrl("/subscription?txn={$transaction->order_id}"));

        $this->assertSame(GatewayTransactionStatus::Success, $transaction->refresh()->status);
    }

    public function test_owner_cannot_refresh_another_tenants_transaction(): void
    {
        $this->enablePaytm();
        $foreign = GatewayTransaction::factory()->pending()->create();
        $this->fakePaytmStatus('TXN_SUCCESS');

        $this->actingAs($this->owner)->postToTenant("/subscription/transactions/{$foreign->id}/refresh")->assertNotFound();
        $this->assertSame(GatewayTransactionStatus::Pending, $foreign->refresh()->status);
    }

    public function test_manager_cannot_refresh_a_transaction(): void
    {
        $transaction = $this->pendingTransaction();

        $this->actingAs($this->userWithRole('Manager'))->postToTenant("/subscription/transactions/{$transaction->id}/refresh")->assertForbidden();
    }

    public function test_payments_list_shows_status_and_check_status_only_for_unpaid_attempts(): void
    {
        $this->enablePaytm();
        $this->pendingTransaction(['order_id' => 'SFPPENDING1']);
        $this->pendingTransaction(['order_id' => 'SFPSUCCESS1', 'status' => GatewayTransactionStatus::Success]);

        $this->actingAs($this->owner)->getFromTenant('/subscription/transactions')
            ->assertSee('SFPPENDING1')
            ->assertSee('SFPSUCCESS1')
            ->assertSee('Check status');
    }

    public function test_page_lists_only_this_tenants_transactions(): void
    {
        $this->enablePaytm();
        GatewayTransaction::factory()->create(['order_id' => 'SFPOTHERTENANT']);

        $this->actingAs($this->owner)->getFromTenant('/subscription/transactions')->assertDontSee('SFPOTHERTENANT');
    }

    public function test_subscription_page_shows_info_and_a_renew_button_instead_of_the_payment_form(): void
    {
        $this->enablePaytm();

        $this->actingAs($this->owner)->getFromTenant('/subscription')
            ->assertOk()
            ->assertSee('Valid until')
            ->assertSee('Renew subscription')
            ->assertSee('/subscription/plans')
            ->assertDontSee('name="gateway"', false)
            ->assertDontSee('Total payable');
    }

    public function test_subscription_page_links_to_the_transactions_and_payment_history_pages(): void
    {
        $this->pendingTransaction(['order_id' => 'SFPNOTONMAINPAGE']);

        $this->actingAs($this->owner)->getFromTenant('/subscription')
            ->assertOk()
            ->assertSee('Online transactions')
            ->assertSee('Payment history')
            ->assertSee('/subscription/transactions')
            ->assertSee('/subscription/payments')
            ->assertDontSee('SFPNOTONMAINPAGE');
    }

    public function test_payment_history_page_lists_this_tenants_confirmed_payments_only(): void
    {
        SubscriptionPayment::factory()->create(['tenant_id' => $this->tenant->id, 'reference' => 'MY-REF-1']);
        SubscriptionPayment::factory()->create(['reference' => 'OTHER-REF-2']);

        $this->actingAs($this->owner)->getFromTenant('/subscription/payments')
            ->assertOk()
            ->assertSee('MY-REF-1')
            ->assertDontSee('OTHER-REF-2');
    }

    public function test_guest_is_redirected_from_the_new_subscription_pages(): void
    {
        $this->getFromTenant('/subscription/transactions')->assertRedirect();
        $this->getFromTenant('/subscription/payments')->assertRedirect();
    }

    public function test_refresh_from_the_transactions_page_returns_to_it(): void
    {
        $this->enablePaytm();
        $transaction = $this->pendingTransaction();
        Http::fake(['*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'PENDING', 'resultCode' => '400', 'resultMsg' => 'Txn Pending'], 'txnId' => null, 'orderId' => $transaction->order_id]])]);

        $this->actingAs($this->owner)->postToTenant("/subscription/transactions/{$transaction->id}/refresh", ['from' => 'transactions'])
            ->assertRedirect()
            ->assertSessionHas('status');
    }
}
