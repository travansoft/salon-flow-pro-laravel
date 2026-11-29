<?php

namespace App\Services\SuperAdmin;

use App\Mail\PaymentApprovedMail;
use App\Mail\PaymentRejectedMail;
use App\Models\PaymentRequest;
use App\Models\PlatformAdmin;
use App\Models\SubscriptionPayment;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Services\SubscriptionService;
use DomainException;
use Illuminate\Support\Facades\Mail;

class PaymentRequestReviewService
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private SubscriptionRepositoryInterface $subscriptionRepository,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    public function approve(PaymentRequest $request, ?PlatformAdmin $admin): SubscriptionPayment
    {
        $fresh = $this->pendingOrFail($request);

        $payment = $this->subscriptions->approvePaymentRequest($fresh, $admin);

        $this->activityLogger->log('payment_request.approved', "Approved payment request #{$fresh->id} of {$fresh->amount} for \"{$fresh->tenant->name}\"", $fresh);

        $this->notify($fresh->tenant->owner_email, new PaymentApprovedMail($fresh));

        return $payment;
    }

    public function reject(PaymentRequest $request, string $reason, ?PlatformAdmin $admin): PaymentRequest
    {
        $fresh = $this->pendingOrFail($request);

        $rejected = $this->subscriptions->rejectPaymentRequest($fresh, $reason, $admin);

        $this->activityLogger->log('payment_request.rejected', "Rejected payment request #{$fresh->id} for \"{$fresh->tenant->name}\": {$reason}", $fresh);

        $this->notify($fresh->tenant->owner_email, new PaymentRejectedMail($rejected));

        return $rejected;
    }

    private function pendingOrFail(PaymentRequest $request): PaymentRequest
    {
        $fresh = $this->subscriptionRepository->findPaymentRequest($request->id);

        if ($fresh === null || $fresh->status !== 'pending') {
            throw new DomainException('This payment request has already been reviewed.');
        }

        return $fresh;
    }

    private function notify(?string $email, PaymentApprovedMail|PaymentRejectedMail $mail): void
    {
        if ($email === null || $email === '') {
            return;
        }

        Mail::to($email)->queue($mail);
    }
}
