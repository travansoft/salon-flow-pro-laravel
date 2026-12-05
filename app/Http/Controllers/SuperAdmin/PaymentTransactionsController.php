<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\GatewayTransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\RefundGatewayTransactionRequest;
use App\Models\GatewayTransaction;
use App\Repositories\Contracts\GatewayTransactionRepositoryInterface;
use App\Services\Payments\Exceptions\GatewayException;
use App\Services\Payments\GatewayPaymentService;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\SuperAdminUrl;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentTransactionsController extends Controller
{
    public function __construct(
        private GatewayTransactionRepositoryInterface $transactions,
        private GatewayPaymentService $payments,
        private PaymentGatewayManager $drivers,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'status' => GatewayTransactionStatus::tryFrom((string) $request->query('status'))?->value,
            'gateway' => $this->drivers->supports((string) $request->query('gateway')) ? $request->query('gateway') : null,
            'search' => $request->string('search')->trim()->value() ?: null,
            'from' => $request->query('from') ?: null,
            'to' => $request->query('to') ?: null,
        ];

        return view('super-admin.payment-transactions.index', [
            'transactions' => $this->transactions->paginate($filters)->withQueryString(),
            'filters' => $filters,
            'totals' => $this->transactions->totals(),
            'statuses' => GatewayTransactionStatus::cases(),
            'gateways' => $this->drivers->all(),
        ]);
    }

    public function show(GatewayTransaction $transaction): View
    {
        return view('super-admin.payment-transactions.show', [
            'transaction' => $transaction->load('tenant', 'plan', 'refunds', 'subscriptionPayment'),
        ]);
    }

    public function refresh(GatewayTransaction $transaction): RedirectResponse
    {
        try {
            $fresh = $this->payments->refreshStatus($transaction);
        } catch (GatewayException $exception) {
            return $this->backToShow($transaction)->withErrors(['payment_transaction' => $exception->getMessage()]);
        }

        return $this->backToShow($transaction)->with('status', "Status refreshed: {$fresh->status->label()}.");
    }

    public function refund(RefundGatewayTransactionRequest $request, GatewayTransaction $transaction): RedirectResponse
    {
        try {
            $refund = $this->payments->refund($transaction, (float) $request->validated('amount'), $request->validated('reason'), auth('super_admin')->user());
        } catch (DomainException $exception) {
            return $this->backToShow($transaction)->withErrors(['payment_transaction' => $exception->getMessage()]);
        } catch (GatewayException $exception) {
            return $this->backToShow($transaction)->withErrors(['payment_transaction' => "Refund was requested but not confirmed: {$exception->getMessage()} Use Refresh status to check it."]);
        }

        return $this->backToShow($transaction)->with('status', "Refund {$refund->status->label()}.");
    }

    private function backToShow(GatewayTransaction $transaction): RedirectResponse
    {
        return redirect($this->superAdminUrl->route('superAdmin.paymentTransactions.show', $transaction));
    }
}
