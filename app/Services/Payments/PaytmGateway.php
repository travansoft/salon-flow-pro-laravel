<?php

namespace App\Services\Payments;

use App\Enums\GatewayRefundStatus;
use App\Enums\GatewayTransactionStatus;
use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use App\Models\PaymentGateway;
use App\Services\Payments\Contracts\PaymentGatewayDriver;
use App\Services\Payments\Data\CheckoutSession;
use App\Services\Payments\Data\GatewayRefundResult;
use App\Services\Payments\Data\GatewayStatusResult;
use App\Services\Payments\Exceptions\GatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class PaytmGateway implements PaymentGatewayDriver
{
    public const Code = 'paytm';

    private const TestHost = 'https://securestage.paytmpayments.com';

    private const LiveHost = 'https://securegw.paytmpayments.com';

    private const TimeoutSeconds = 20;

    public function __construct(private PaytmChecksum $checksum) {}

    public function code(): string
    {
        return self::Code;
    }

    public function label(): string
    {
        return 'Paytm';
    }

    /** @return array<int, array{key: string, label: string, secret: bool, required: bool, help: ?string}> */
    public function credentialFields(): array
    {
        return [
            ['key' => 'merchant_id', 'label' => 'Merchant ID (MID)', 'secret' => false, 'required' => true, 'help' => null],
            ['key' => 'merchant_key', 'label' => 'Merchant key', 'secret' => true, 'required' => true, 'help' => 'Kept encrypted. Leave blank to keep the saved key.'],
            ['key' => 'website', 'label' => 'Website name', 'secret' => false, 'required' => true, 'help' => 'WEBSTAGING for test, DEFAULT (or the name Paytm gave you) for live.'],
            ['key' => 'base_url', 'label' => 'API host override', 'secret' => false, 'required' => false, 'help' => 'Optional. Defaults to Paytm\'s staging or production host for the selected mode.'],
        ];
    }

    /** @param array<string, mixed> $credentials */
    public function hasRequiredCredentials(array $credentials): bool
    {
        foreach (['merchant_id', 'merchant_key', 'website'] as $key) {
            if (! filled($credentials[$key] ?? null)) {
                return false;
            }
        }

        return true;
    }

    public function initiate(PaymentGateway $gateway, GatewayTransaction $transaction, string $callbackUrl, string $customerId): CheckoutSession
    {
        $mid = $this->required($gateway, 'merchant_id');

        $body = [
            'requestType' => 'Payment',
            'mid' => $mid,
            'websiteName' => $this->required($gateway, 'website'),
            'orderId' => $transaction->order_id,
            'callbackUrl' => $callbackUrl,
            'txnAmount' => [
                'value' => number_format((float) $transaction->amount, 2, '.', ''),
                'currency' => $transaction->currency,
            ],
            'userInfo' => ['custId' => $customerId],
        ];

        $response = $this->post($gateway, '/theia/api/v1/initiateTransaction', $body, ['mid' => $mid, 'orderId' => $transaction->order_id]);
        $token = $response['body']['txnToken'] ?? null;

        if (($response['body']['resultInfo']['resultStatus'] ?? null) !== 'S' || ! filled($token)) {
            throw new GatewayException($response['body']['resultInfo']['resultMsg'] ?? 'Paytm could not start the payment.');
        }

        return new CheckoutSession('admin.subscription.gateways.paytm', [
            'script_url' => "{$this->host($gateway)}/merchantpgpui/checkoutjs/merchants/{$mid}.js",
            'order_id' => $transaction->order_id,
            'token' => $token,
            'amount' => number_format((float) $transaction->amount, 2, '.', ''),
            'mid' => $mid,
        ]);
    }

    public function fetchStatus(PaymentGateway $gateway, GatewayTransaction $transaction): GatewayStatusResult
    {
        $body = ['mid' => $this->required($gateway, 'merchant_id'), 'orderId' => $transaction->order_id];

        return $this->statusResultFrom($this->post($gateway, '/v3/order/status', $body));
    }

    public function refund(PaymentGateway $gateway, GatewayTransaction $transaction, GatewayRefund $refund): GatewayRefundResult
    {
        if (! filled($transaction->gateway_txn_id)) {
            throw new GatewayException('This payment has no Paytm transaction id to refund against.');
        }

        $body = [
            'mid' => $this->required($gateway, 'merchant_id'),
            'txnType' => 'REFUND',
            'orderId' => $transaction->order_id,
            'txnId' => $transaction->gateway_txn_id,
            'refId' => $refund->ref_id,
            'refundAmount' => number_format((float) $refund->amount, 2, '.', ''),
        ];

        return $this->refundResultFrom($this->post($gateway, '/refund/apply', $body));
    }

    public function fetchRefundStatus(PaymentGateway $gateway, GatewayTransaction $transaction, GatewayRefund $refund): GatewayRefundResult
    {
        $body = [
            'mid' => $this->required($gateway, 'merchant_id'),
            'orderId' => $transaction->order_id,
            'refId' => $refund->ref_id,
        ];

        return $this->refundResultFrom($this->post($gateway, '/v2/refund/status', $body));
    }

    /** @param array<string, mixed> $payload */
    public function verifyNotification(PaymentGateway $gateway, array $payload): bool
    {
        $received = $payload['CHECKSUMHASH'] ?? null;
        $key = $gateway->credential('merchant_key');

        if (! is_string($received) || $received === '' || $key === null) {
            return false;
        }

        unset($payload['CHECKSUMHASH']);

        foreach ($payload as $value) {
            if (is_array($value)) {
                return false;
            }
        }

        return $this->checksum->verify($payload, $key, $received);
    }

    /** @param array<string, mixed> $payload */
    public function orderIdFrom(array $payload): ?string
    {
        $orderId = $payload['ORDERID'] ?? $payload['orderId'] ?? null;

        return is_string($orderId) && $orderId !== '' ? $orderId : null;
    }

    /** @param array<string, mixed> $response */
    private function statusResultFrom(array $response): GatewayStatusResult
    {
        $body = $response['body'] ?? [];
        $info = $body['resultInfo'] ?? [];

        $status = match ($info['resultStatus'] ?? null) {
            'TXN_SUCCESS' => GatewayTransactionStatus::Success,
            'TXN_FAILURE' => GatewayTransactionStatus::Failed,
            'PENDING' => GatewayTransactionStatus::Pending,
            default => null,
        };

        return new GatewayStatusResult(
            status: $status,
            gatewayTxnId: $this->nullableString($body['txnId'] ?? null),
            bankTxnId: $this->nullableString($body['bankTxnId'] ?? null),
            paymentMode: $this->nullableString($body['paymentMode'] ?? null),
            amount: isset($body['txnAmount']) ? (float) $body['txnAmount'] : null,
            code: $this->nullableString($info['resultCode'] ?? null),
            message: $this->nullableString($info['resultMsg'] ?? null),
            raw: $response,
        );
    }

    /** @param array<string, mixed> $response */
    private function refundResultFrom(array $response): GatewayRefundResult
    {
        $body = $response['body'] ?? [];
        $info = $body['resultInfo'] ?? [];

        $status = match ($info['resultStatus'] ?? null) {
            'TXN_SUCCESS' => GatewayRefundStatus::Success,
            'TXN_FAILURE' => GatewayRefundStatus::Failed,
            'PENDING' => GatewayRefundStatus::Pending,
            default => null,
        };

        return new GatewayRefundResult(
            status: $status,
            gatewayRefundId: $this->nullableString($body['refundId'] ?? null),
            message: $this->nullableString($info['resultMsg'] ?? null),
            raw: $response,
        );
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    private function post(PaymentGateway $gateway, string $path, array $body, array $query = []): array
    {
        $key = $this->required($gateway, 'merchant_key');
        $signature = $this->checksum->generate(json_encode($body, JSON_UNESCAPED_SLASHES), $key);
        $payload = json_encode(['body' => $body, 'head' => ['signature' => $signature]], JSON_UNESCAPED_SLASHES);

        try {
            $response = Http::timeout(self::TimeoutSeconds)
                ->acceptJson()
                ->withBody($payload, 'application/json')
                ->post($this->host($gateway).$path.($query === [] ? '' : '?'.http_build_query($query)));
        } catch (ConnectionException $exception) {
            throw new GatewayException('Could not reach Paytm. Please try again.', 0, $exception);
        }

        $decoded = $response->json();

        if (! is_array($decoded)) {
            throw new GatewayException("Paytm returned an unreadable response (HTTP {$response->status()}).");
        }

        return $decoded;
    }

    private function host(PaymentGateway $gateway): string
    {
        $override = $gateway->credential('base_url');

        if ($override !== null) {
            return rtrim($override, '/');
        }

        return $gateway->isLive() ? self::LiveHost : self::TestHost;
    }

    private function required(PaymentGateway $gateway, string $key): string
    {
        $value = $gateway->credential($key);

        if ($value === null) {
            throw new GatewayException('Paytm credentials are incomplete.');
        }

        return $value;
    }

    private function nullableString(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }
}
