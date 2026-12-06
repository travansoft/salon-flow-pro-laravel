<?php

namespace App\Http\Controllers;

use App\Services\Payments\Exceptions\GatewayException;
use App\Services\Payments\GatewayPaymentService;
use App\Services\SalonSubscriptionService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionTransactionsController extends Controller
{
    public function __construct(
        private SalonSubscriptionService $subscriptions,
        private GatewayPaymentService $payments,
        private TenantContext $tenantContext,
        private TenantUrl $tenantUrl,
    ) {}

    public function index(): View
    {
        abort_unless(auth()->user()->can('subscription.view'), 403);

        return view('admin.subscription.transactions', [
            'transactions' => $this->subscriptions->onlineTransactions($this->tenantContext->get()),
        ]);
    }

    public function refresh(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('subscription.manage'), 403);

        $transaction = $this->payments->findOwnedById($this->tenantContext->get(), (int) $request->route('transactionId'));

        abort_if($transaction === null, 404);

        $fromList = $request->input('from') === 'transactions';
        $listUrl = $this->tenantUrl->route('subscription.transactions.index');

        try {
            $transaction = $this->payments->refreshStatus($transaction);
        } catch (GatewayException) {
            return redirect($fromList ? $listUrl : $this->tenantUrl->route('subscription.show'))
                ->with('error', 'Could not reach the payment gateway. Please try again in a moment.');
        }

        if ($fromList) {
            return redirect($listUrl)->with('status', "Order {$transaction->order_id} is now {$transaction->status->label()}.");
        }

        return redirect($this->tenantUrl->route('subscription.show', ['txn' => $transaction->order_id]));
    }
}
