<?php

namespace App\Http\Controllers;

use App\Http\Requests\StartCheckoutRequest;
use App\Services\Payments\Exceptions\GatewayException;
use App\Services\Payments\GatewayPaymentService;
use App\Services\SalonSubscriptionService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(
        private SalonSubscriptionService $subscriptions,
        private GatewayPaymentService $payments,
        private TenantContext $tenantContext,
        private TenantUrl $tenantUrl,
    ) {}

    public function show(Request $request): View
    {
        abort_unless(auth()->user()->can('subscription.view'), 403);

        $tenant = $this->tenantContext->get();
        $orderId = $request->string('txn')->value();

        return view('admin.subscription.show', [
            ...$this->subscriptions->pageData($tenant, $request->string('plan')->value() ?: null, $request->string('period')->value() ?: null),
            'gateways' => $this->payments->availableGateways(),
            'returned_transaction' => $orderId === '' ? null : $this->payments->findOwned($tenant, $orderId),
        ]);
    }

    public function checkout(StartCheckoutRequest $request): View|RedirectResponse
    {
        abort_unless(auth()->user()->can('subscription.manage'), 403);

        $gatewayCode = $request->validated('gateway');

        try {
            $checkout = $this->payments->startCheckout(
                $this->tenantContext->get(),
                $request->user(),
                (int) $request->validated('plan_id'),
                $request->validated('period'),
                $gatewayCode,
                $this->tenantUrl->route('subscription.callback', ['gateway' => $gatewayCode]),
            );
        } catch (DomainException|GatewayException $exception) {
            return redirect($this->tenantUrl->route('subscription.show'))->with('error', $exception->getMessage());
        }

        return view('admin.subscription.checkout', [
            'transaction' => $checkout['transaction'],
            'session' => $checkout['session'],
        ]);
    }

    public function callback(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->get();

        try {
            $transaction = $this->payments->handleNotification((string) $request->route('gateway'), $request->all());
        } catch (DomainException) {
            abort(400);
        } catch (GatewayException $exception) {
            report($exception);

            return redirect($this->tenantUrl->route('subscription.show'))
                ->with('error', 'We could not confirm your payment yet. It will be updated shortly; you can also check its status below.');
        }

        abort_unless($transaction->tenant_id === $tenant->id, 404);

        return redirect($this->tenantUrl->route('subscription.show', ['txn' => $transaction->order_id]));
    }

    public function refreshTransaction(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('subscription.manage'), 403);

        $transaction = $this->payments->findOwnedById($this->tenantContext->get(), (int) $request->route('transactionId'));

        abort_if($transaction === null, 404);

        try {
            $transaction = $this->payments->refreshStatus($transaction);
        } catch (GatewayException) {
            return redirect($this->tenantUrl->route('subscription.show'))->with('error', 'Could not reach the payment gateway. Please try again in a moment.');
        }

        return redirect($this->tenantUrl->route('subscription.show', ['txn' => $transaction->order_id]));
    }
}
