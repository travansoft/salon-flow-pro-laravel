<?php

namespace App\Services\Payments;

use App\Enums\GatewayRefundStatus;
use App\Enums\GatewayTransactionStatus;
use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use App\Models\PaymentGateway;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\GatewayTransactionRepositoryInterface;
use App\Repositories\Contracts\PaymentGatewayRepositoryInterface;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Services\Formatter;
use App\Services\Payments\Data\CheckoutSession;
use App\Services\Payments\Data\GatewayRefundResult;
use App\Services\Payments\Data\GatewayStatusResult;
use App\Services\Payments\Exceptions\GatewayException;
use App\Services\SalonSubscriptionService;
use App\Services\SubscriptionService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GatewayPaymentService
{
    public const PaymentMethod = 'paytm';

    public function __construct(
        private PaymentGatewayManager $drivers,
        private PaymentGatewayRepositoryInterface $gateways,
        private GatewayTransactionRepositoryInterface $transactions,
        private PlanRepositoryInterface $plans,
        private SalonSubscriptionService $salonSubscriptions,
        private SubscriptionService $subscriptions,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    /** @return Collection<int, PaymentGateway> */
    public function availableGateways(): Collection
    {
        return $this->gateways->enabled()->filter(
            fn (PaymentGateway $gateway): bool => $this->drivers->supports($gateway->code)
                && $this->drivers->driver($gateway->code)->hasRequiredCredentials($gateway->credentials ?? [])
        )->values();
    }

    /**
     * @return array{transaction: GatewayTransaction, session: CheckoutSession}
     *
     * @throws DomainException when the gateway or plan cannot be used
     * @throws GatewayException when the gateway rejects the request
     */
    public function startCheckout(Tenant $tenant, User $user, int $planId, string $period, string $gatewayCode, string $callbackUrl): array
    {
        $gateway = $this->availableGateways()->firstWhere('code', $gatewayCode);

        if ($gateway === null) {
            throw new DomainException('This payment method is not available right now.');
        }

        $plan = $this->plans->findById($planId);

        if ($plan === null || ! $plan->is_active) {
            throw new DomainException('Please choose an available plan.');
        }

        $quote = $this->salonSubscriptions->payableQuote($tenant, $plan, $period);

        $transaction = $this->transactions->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'initiated_by' => $user->id,
            'gateway' => $gateway->code,
            'order_id' => $this->newOrderId($tenant),
            'status' => GatewayTransactionStatus::Initiated,
            'period' => $quote['period'],
            'months' => $quote['months'],
            'amount' => $quote['total'],
            'gst_amount' => $quote['gst'],
            'currency' => 'INR',
        ]);

        try {
            $session = $this->drivers->driver($gateway->code)->initiate($gateway, $transaction, $callbackUrl, "T{$tenant->id}U{$user->id}");
        } catch (GatewayException $exception) {
            $this->transactions->update($transaction, [
                'status' => GatewayTransactionStatus::Failed,
                'response_message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $this->transactions->update($transaction, ['gateway_token' => $session->data['token'] ?? null]);

        return ['transaction' => $transaction, 'session' => $session];
    }

    /**
     * Handles a callback or webhook: the signature proves it came from the
     * gateway, and the status is then re-read from the gateway's own API
     * rather than trusting the posted values.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws DomainException when the notification is not authentic or unknown
     * @throws GatewayException when the gateway status API cannot be reached
     */
    public function handleNotification(string $gatewayCode, array $payload): GatewayTransaction
    {
        $gateway = $this->gateways->findByCode($gatewayCode);

        if ($gateway === null || ! $this->drivers->supports($gatewayCode)) {
            throw new DomainException('Unknown payment gateway.');
        }

        $driver = $this->drivers->driver($gatewayCode);

        if (! $driver->verifyNotification($gateway, $payload)) {
            throw new DomainException('Notification signature is invalid.');
        }

        $orderId = $driver->orderIdFrom($payload);
        $transaction = $orderId === null ? null : $this->transactions->findByOrderId($orderId);

        if ($transaction === null || $transaction->gateway !== $gatewayCode) {
            throw new DomainException('Notification does not match any transaction.');
        }

        return $this->refreshStatus($transaction);
    }

    /** @throws GatewayException */
    public function refreshStatus(GatewayTransaction $transaction): GatewayTransaction
    {
        $gateway = $this->gatewayFor($transaction);
        $result = $this->drivers->driver($transaction->gateway)->fetchStatus($gateway, $transaction);

        $this->applyStatus($transaction, $result);

        $fresh = $this->transactions->findById($transaction->id);

        foreach ($this->transactions->pendingRefundsFor($fresh->id) as $refund) {
            $this->refreshRefund($gateway, $fresh, $refund);
        }

        return $this->transactions->findById($transaction->id);
    }

    public function findOwned(Tenant $tenant, string $orderId): ?GatewayTransaction
    {
        $transaction = $this->transactions->findByOrderId($orderId);

        return $transaction !== null && $transaction->tenant_id === $tenant->id ? $transaction : null;
    }

    public function findOwnedById(Tenant $tenant, int $id): ?GatewayTransaction
    {
        $transaction = $this->transactions->findById($id);

        return $transaction !== null && $transaction->tenant_id === $tenant->id ? $transaction : null;
    }

    /**
     * @throws DomainException when the refund is not allowed
     * @throws GatewayException when the gateway could not confirm the refund
     */
    public function refund(GatewayTransaction $transaction, float $amount, ?string $reason, ?PlatformAdmin $admin): GatewayRefund
    {
        if (! $transaction->isSuccessful()) {
            throw new DomainException('Only successful payments can be refunded.');
        }

        $amount = round($amount, 2);
        $refundable = round((float) $transaction->amount - $this->transactions->reservedRefundAmount($transaction->id), 2);

        if ($amount <= 0) {
            throw new DomainException('Enter a refund amount greater than zero.');
        }

        if ($amount > $refundable) {
            throw new DomainException('The refund cannot exceed the remaining refundable amount of ₹'.Formatter::number($refundable).'.');
        }

        $gateway = $this->gatewayFor($transaction);

        $refund = $this->transactions->createRefund([
            'tenant_id' => $transaction->tenant_id,
            'gateway_transaction_id' => $transaction->id,
            'ref_id' => 'RF'.$transaction->id.strtoupper(Str::random(10)),
            'amount' => $amount,
            'status' => GatewayRefundStatus::Pending,
            'reason' => $reason,
            'initiated_by' => $admin?->id,
        ]);

        $this->syncRefundedAmount($transaction);

        $this->activityLogger->log('gateway_refund.requested', "Requested refund of ₹{$amount} on order {$transaction->order_id} for \"{$transaction->tenant->name}\"", $transaction);

        try {
            $result = $this->drivers->driver($transaction->gateway)->refund($gateway, $transaction, $refund);
        } catch (GatewayException $exception) {
            $this->transactions->updateRefund($refund, ['response_message' => $exception->getMessage()]);

            throw $exception;
        }

        $this->applyRefundResult($transaction, $refund, $result);

        return $refund->refresh();
    }

    private function refreshRefund(PaymentGateway $gateway, GatewayTransaction $transaction, GatewayRefund $refund): void
    {
        try {
            $result = $this->drivers->driver($transaction->gateway)->fetchRefundStatus($gateway, $transaction, $refund);
        } catch (GatewayException $exception) {
            report($exception);

            return;
        }

        $this->applyRefundResult($transaction, $refund, $result);
    }

    private function applyRefundResult(GatewayTransaction $transaction, GatewayRefund $refund, GatewayRefundResult $result): void
    {
        $this->transactions->updateRefund($refund, [
            'status' => $result->status ?? $refund->status,
            'gateway_refund_id' => $result->gatewayRefundId ?? $refund->gateway_refund_id,
            'response_message' => $result->message,
            'raw_response' => $result->raw,
            'last_checked_at' => now(),
        ]);

        $this->syncRefundedAmount($transaction);
    }

    private function syncRefundedAmount(GatewayTransaction $transaction): void
    {
        $this->transactions->update($transaction, [
            'refunded_amount' => $this->transactions->reservedRefundAmount($transaction->id),
        ]);
    }

    private function applyStatus(GatewayTransaction $transaction, GatewayStatusResult $result): void
    {
        DB::transaction(function () use ($transaction, $result): void {
            $locked = $this->transactions->findForUpdate($transaction->id);

            if ($locked->isSuccessful()) {
                $this->transactions->update($locked, ['last_checked_at' => now()]);

                return;
            }

            $details = [
                'gateway_txn_id' => $result->gatewayTxnId ?? $locked->gateway_txn_id,
                'bank_txn_id' => $result->bankTxnId ?? $locked->bank_txn_id,
                'payment_mode' => $result->paymentMode ?? $locked->payment_mode,
                'response_code' => $result->code,
                'response_message' => $result->message,
                'raw_response' => $result->raw,
                'last_checked_at' => now(),
            ];

            if ($result->status === null) {
                $this->transactions->update($locked, $details);

                return;
            }

            if ($result->status !== GatewayTransactionStatus::Success) {
                $this->transactions->update($locked, [...$details, 'status' => $result->status]);

                return;
            }

            if ($result->amount !== null && abs($result->amount - (float) $locked->amount) > 0.009) {
                $this->transactions->update($locked, [
                    ...$details,
                    'status' => GatewayTransactionStatus::Failed,
                    'response_message' => "Amount mismatch: gateway reported ₹{$result->amount}, expected ₹{$locked->amount}.",
                ]);

                return;
            }

            $this->creditSubscription($locked, $details);
        });
    }

    /** @param array<string, mixed> $details */
    private function creditSubscription(GatewayTransaction $transaction, array $details): void
    {
        $payment = $this->subscriptions->recordPayment($transaction->tenant, [
            'amount' => $transaction->amount,
            'gst_amount' => $transaction->gst_amount,
            'method' => self::PaymentMethod,
            'reference' => $details['gateway_txn_id'] ?? $transaction->order_id,
            'gateway_payment_id' => $details['gateway_txn_id'] ?? null,
            'months' => $transaction->months,
            'plan_id' => $transaction->plan_id,
            'notes' => "Online payment, order {$transaction->order_id}",
        ]);

        $this->transactions->update($transaction, [
            ...$details,
            'status' => GatewayTransactionStatus::Success,
            'paid_at' => now(),
            'subscription_payment_id' => $payment->id,
        ]);
    }

    private function gatewayFor(GatewayTransaction $transaction): PaymentGateway
    {
        $gateway = $this->gateways->findByCode($transaction->gateway);

        if ($gateway === null || ! $this->drivers->supports($transaction->gateway)) {
            throw new GatewayException('This payment gateway is no longer configured.');
        }

        return $gateway;
    }

    private function newOrderId(Tenant $tenant): string
    {
        return 'SFP'.$tenant->id.now()->format('ymdHis').strtoupper(Str::random(4));
    }
}
