<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\RejectPaymentRequestRequest;
use App\Models\PaymentRequest;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Services\SuperAdmin\PaymentRequestReviewService;
use App\Services\SuperAdminUrl;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentRequestsController extends Controller
{
    private const Statuses = ['pending', 'approved', 'rejected'];

    public function __construct(
        private SubscriptionRepositoryInterface $subscriptionRepository,
        private PaymentRequestReviewService $reviewService,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $status = in_array($status, self::Statuses, true) ? $status : null;

        return view('super-admin.payment-requests.index', [
            'paymentRequests' => $this->subscriptionRepository->paginatePaymentRequests($status)->withQueryString(),
            'status' => $status,
            'pendingCount' => $this->subscriptionRepository->pendingPaymentRequestCount(),
        ]);
    }

    public function show(PaymentRequest $paymentRequest): View
    {
        return view('super-admin.payment-requests.show', [
            'paymentRequest' => $paymentRequest->load('tenant', 'plan'),
            'hasReceipt' => $this->receiptExists($paymentRequest),
        ]);
    }

    public function receipt(PaymentRequest $paymentRequest): StreamedResponse
    {
        abort_unless($this->receiptExists($paymentRequest), 404);

        return Storage::disk('local')->response($paymentRequest->receipt_path);
    }

    public function approve(PaymentRequest $paymentRequest): RedirectResponse
    {
        try {
            $this->reviewService->approve($paymentRequest, auth('super_admin')->user());
        } catch (DomainException $exception) {
            return $this->backToShow($paymentRequest)->withErrors(['payment_request' => $exception->getMessage()]);
        }

        return $this->backToShow($paymentRequest)->with('status', 'Payment approved and validity extended.');
    }

    public function reject(RejectPaymentRequestRequest $request, PaymentRequest $paymentRequest): RedirectResponse
    {
        try {
            $this->reviewService->reject($paymentRequest, $request->validated('reason'), auth('super_admin')->user());
        } catch (DomainException $exception) {
            return $this->backToShow($paymentRequest)->withErrors(['payment_request' => $exception->getMessage()]);
        }

        return $this->backToShow($paymentRequest)->with('status', 'Payment request rejected.');
    }

    private function receiptExists(PaymentRequest $paymentRequest): bool
    {
        return $paymentRequest->receipt_path !== null && Storage::disk('local')->exists($paymentRequest->receipt_path);
    }

    private function backToShow(PaymentRequest $paymentRequest): RedirectResponse
    {
        return redirect($this->superAdminUrl->route('superAdmin.paymentRequests.show', $paymentRequest));
    }
}
