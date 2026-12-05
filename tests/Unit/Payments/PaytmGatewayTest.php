<?php

namespace Tests\Unit\Payments;

use App\Enums\GatewayRefundStatus;
use App\Enums\GatewayTransactionStatus;
use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use App\Models\PaymentGateway;
use App\Services\Payments\Exceptions\GatewayException;
use App\Services\Payments\PaytmChecksum;
use App\Services\Payments\PaytmGateway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaytmGatewayTest extends TestCase
{
    private const Key = 'TestKey123456789';

    private function gateway(string $mode = 'test', array $credentials = []): PaymentGateway
    {
        return new PaymentGateway([
            'code' => 'paytm',
            'name' => 'Paytm',
            'mode' => $mode,
            'credentials' => [
                'merchant_id' => 'TESTMID0000000000001',
                'merchant_key' => self::Key,
                'website' => 'WEBSTAGING',
                ...$credentials,
            ],
        ]);
    }

    private function transaction(): GatewayTransaction
    {
        return new GatewayTransaction([
            'order_id' => 'SFP1ORDER',
            'amount' => 1178.82,
            'currency' => 'INR',
            'gateway_txn_id' => 'TXN123',
        ]);
    }

    private function driver(): PaytmGateway
    {
        return new PaytmGateway(new PaytmChecksum);
    }

    public function test_initiate_returns_checkout_data_and_signs_the_request_body(): void
    {
        Http::fake(['*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'S'], 'txnToken' => 'tok-1']])]);

        $session = $this->driver()->initiate($this->gateway(), $this->transaction(), 'https://x.test/callback', 'T1U1');

        $this->assertSame('tok-1', $session->data['token']);
        $this->assertSame('1178.82', $session->data['amount']);
        $this->assertStringContainsString('securestage.paytmpayments.com/merchantpgpui/checkoutjs/merchants/TESTMID0000000000001.js', $session->data['script_url']);

        Http::assertSent(function (Request $request): bool {
            $body = $request['body'];

            return str_starts_with($request->url(), 'https://securestage.paytmpayments.com/theia/api/v1/initiateTransaction')
                && $body['orderId'] === 'SFP1ORDER'
                && $body['txnAmount']['value'] === '1178.82'
                && $body['callbackUrl'] === 'https://x.test/callback'
                && (new PaytmChecksum)->verify(json_encode($body, JSON_UNESCAPED_SLASHES), self::Key, $request['head']['signature']);
        });
    }

    public function test_live_mode_uses_the_production_host(): void
    {
        Http::fake(['*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'S'], 'txnToken' => 't']])]);

        $this->driver()->initiate($this->gateway('live'), $this->transaction(), 'https://x.test/cb', 'C1');

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://securegw.paytmpayments.com/'));
    }

    public function test_host_override_wins_over_the_mode_default(): void
    {
        Http::fake(['*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'S'], 'txnToken' => 't']])]);

        $this->driver()->initiate($this->gateway('test', ['base_url' => 'https://gw.example.com/']), $this->transaction(), 'https://x.test/cb', 'C1');

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://gw.example.com/theia/'));
    }

    public function test_initiate_failure_surfaces_the_gateway_message(): void
    {
        Http::fake(['*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'F', 'resultMsg' => 'Invalid MID']]])]);

        $this->expectException(GatewayException::class);
        $this->expectExceptionMessage('Invalid MID');

        $this->driver()->initiate($this->gateway(), $this->transaction(), 'https://x.test/cb', 'C1');
    }

    public function test_network_failure_becomes_a_gateway_exception(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->expectException(GatewayException::class);

        $this->driver()->fetchStatus($this->gateway(), $this->transaction());
    }

    public function test_unreadable_response_becomes_a_gateway_exception(): void
    {
        Http::fake(['*' => Http::response('<html>bad gateway</html>', 502)]);

        $this->expectException(GatewayException::class);

        $this->driver()->fetchStatus($this->gateway(), $this->transaction());
    }

    public function test_status_results_map_to_transaction_statuses(): void
    {
        $cases = [
            'TXN_SUCCESS' => GatewayTransactionStatus::Success,
            'TXN_FAILURE' => GatewayTransactionStatus::Failed,
            'PENDING' => GatewayTransactionStatus::Pending,
            'SOMETHING_ELSE' => null,
        ];

        $sequence = Http::sequence();

        foreach (array_keys($cases) as $resultStatus) {
            $sequence->push(['body' => [
                'resultInfo' => ['resultStatus' => $resultStatus, 'resultCode' => '01', 'resultMsg' => 'msg'],
                'txnId' => 'TXN9', 'bankTxnId' => 'BANK9', 'txnAmount' => '1178.82', 'paymentMode' => 'UPI',
            ]]);
        }

        Http::fake(['*' => $sequence]);

        foreach ($cases as $resultStatus => $expected) {
            $result = $this->driver()->fetchStatus($this->gateway(), $this->transaction());

            $this->assertSame($expected, $result->status, $resultStatus);
            $this->assertSame('TXN9', $result->gatewayTxnId);
            $this->assertSame(1178.82, $result->amount);
        }
    }

    public function test_refund_sends_the_gateway_txn_id_and_maps_a_pending_result(): void
    {
        Http::fake(['*' => Http::response(['body' => ['resultInfo' => ['resultStatus' => 'PENDING', 'resultMsg' => 'Refund accepted'], 'refundId' => 'RFD1']])]);
        $refund = new GatewayRefund(['ref_id' => 'RF1ABC', 'amount' => 100]);

        $result = $this->driver()->refund($this->gateway(), $this->transaction(), $refund);

        $this->assertSame(GatewayRefundStatus::Pending, $result->status);
        $this->assertSame('RFD1', $result->gatewayRefundId);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/refund/apply')
            && $request['body']['txnId'] === 'TXN123'
            && $request['body']['refId'] === 'RF1ABC'
            && $request['body']['refundAmount'] === '100.00');
    }

    public function test_refund_without_a_gateway_txn_id_is_refused(): void
    {
        $transaction = new GatewayTransaction(['order_id' => 'O1', 'amount' => 10]);

        $this->expectException(GatewayException::class);

        $this->driver()->refund($this->gateway(), $transaction, new GatewayRefund(['ref_id' => 'R', 'amount' => 1]));
    }

    public function test_refund_status_maps_success_and_failure(): void
    {
        $cases = ['TXN_SUCCESS' => GatewayRefundStatus::Success, 'TXN_FAILURE' => GatewayRefundStatus::Failed];
        $sequence = Http::sequence();

        foreach (array_keys($cases) as $resultStatus) {
            $sequence->push(['body' => ['resultInfo' => ['resultStatus' => $resultStatus], 'refundId' => 'R']]);
        }

        Http::fake(['*' => $sequence]);

        foreach ($cases as $expected) {
            $result = $this->driver()->fetchRefundStatus($this->gateway(), $this->transaction(), new GatewayRefund(['ref_id' => 'R1', 'amount' => 1]));

            $this->assertSame($expected, $result->status);
        }
    }

    public function test_notification_verification_accepts_valid_and_rejects_forged_payloads(): void
    {
        $params = ['ORDERID' => 'SFP1ORDER', 'STATUS' => 'TXN_SUCCESS', 'TXNAMOUNT' => '1178.82'];
        $valid = [...$params, 'CHECKSUMHASH' => (new PaytmChecksum)->generate($params, self::Key)];
        $forged = [...$valid, 'TXNAMOUNT' => '1.00'];

        $this->assertTrue($this->driver()->verifyNotification($this->gateway(), $valid));
        $this->assertFalse($this->driver()->verifyNotification($this->gateway(), $forged));
        $this->assertFalse($this->driver()->verifyNotification($this->gateway(), $params));
        $this->assertFalse($this->driver()->verifyNotification($this->gateway(), [...$valid, 'EXTRA' => ['nested']]));
    }

    public function test_order_id_is_read_from_a_notification(): void
    {
        $this->assertSame('SFP1', $this->driver()->orderIdFrom(['ORDERID' => 'SFP1']));
        $this->assertNull($this->driver()->orderIdFrom(['other' => 'x']));
    }

    public function test_required_credentials_check(): void
    {
        $driver = $this->driver();

        $this->assertTrue($driver->hasRequiredCredentials(['merchant_id' => 'a', 'merchant_key' => 'b', 'website' => 'c']));
        $this->assertFalse($driver->hasRequiredCredentials(['merchant_id' => 'a', 'merchant_key' => '', 'website' => 'c']));
        $this->assertFalse($driver->hasRequiredCredentials([]));
    }
}
