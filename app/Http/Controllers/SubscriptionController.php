<?php

namespace App\Http\Controllers;

use App\Http\Requests\Registration\StorePaymentRequestRequest;
use App\Services\SalonSubscriptionService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionController extends Controller
{
    public function __construct(
        private SalonSubscriptionService $subscriptions,
        private TenantContext $tenantContext,
        private TenantUrl $tenantUrl,
    ) {}

    public function show(Request $request): View
    {
        abort_unless(auth()->user()->can('subscription.view'), 403);

        return view('admin.subscription.show', $this->subscriptions->pageData($this->tenantContext->get(), $request->string('plan')->value() ?: null, $request->string('period')->value() ?: null));
    }

    public function storePaymentRequest(StorePaymentRequestRequest $request): RedirectResponse
    {
        abort_unless(auth()->user()->can('subscription.manage'), 403);

        $this->subscriptions->submitPaymentRequest(
            $this->tenantContext->get(),
            $request->user(),
            $request->validated(),
            $request->file('receipt'),
        );

        return redirect($this->tenantUrl->route('subscription.show'))
            ->with('status', 'Payment submitted. We will verify it and extend your validity shortly.');
    }

    public function receipt(Request $request): StreamedResponse
    {
        abort_unless(auth()->user()->can('subscription.view'), 403);

        $paymentRequest = $this->subscriptions->findOwnedRequest($this->tenantContext->get(), (int) $request->route('paymentRequestId'));

        abort_if($paymentRequest === null || $paymentRequest->receipt_path === null, 404);

        $disk = Storage::disk($this->subscriptions->receiptDisk());

        abort_unless($disk->exists($paymentRequest->receipt_path), 404);

        return $disk->response($paymentRequest->receipt_path);
    }
}
