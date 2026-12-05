<?php

namespace Tests\Concerns;

use App\Enums\GatewayTransactionStatus;
use App\Enums\SubscriptionStatus;
use App\Models\GatewayTransaction;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\User;
use App\Services\Payments\PaytmChecksum;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Http;

trait PaysThroughPaytm
{
    use ActsAsTenant;

    protected string $merchantKey = 'TestKey123456789';

    protected function setUpSubscriber(SubscriptionStatus $status = SubscriptionStatus::Locked): User
    {
        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);
        $this->seed(PlanSeeder::class);

        $this->tenant->update([
            'plan_id' => Plan::query()->where('slug', 'growth')->value('id'),
            'subscription_status' => $status,
            'trial_ends_at' => $status === SubscriptionStatus::Trialing ? now()->addDays(5) : null,
            'subscription_ends_at' => null,
        ]);

        return $this->userWithRole('Owner');
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);
        $this->assignToBranch($user);

        return $user;
    }

    protected function enablePaytm(bool $enabled = true): PaymentGateway
    {
        return PaymentGateway::factory()->paytm($enabled)->create();
    }

    protected function growthPlanId(): int
    {
        return (int) Plan::query()->where('slug', 'growth')->value('id');
    }

    /** @param array<string, mixed> $overrides */
    protected function pendingTransaction(array $overrides = []): GatewayTransaction
    {
        return GatewayTransaction::factory()->create([
            'tenant_id' => $this->tenant->id,
            'plan_id' => $this->growthPlanId(),
            'status' => GatewayTransactionStatus::Pending,
            'amount' => 1178.82,
            'gst_amount' => 179.82,
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function signed(array $params): array
    {
        $params['CHECKSUMHASH'] = app(PaytmChecksum::class)->generate($params, $this->merchantKey);

        return $params;
    }

    protected function fakePaytmStatus(string $resultStatus, string|float $amount = '1178.82', string $txnId = '20261205111212800110168000000000001'): void
    {
        Http::fake([
            '*/v3/order/status*' => Http::response([
                'head' => ['responseTimestamp' => '1', 'version' => 'v1'],
                'body' => [
                    'resultInfo' => [
                        'resultStatus' => $resultStatus,
                        'resultCode' => $resultStatus === 'TXN_SUCCESS' ? '01' : '227',
                        'resultMsg' => $resultStatus === 'TXN_SUCCESS' ? 'Txn Success' : 'Txn '.$resultStatus,
                    ],
                    'txnId' => $txnId,
                    'bankTxnId' => '987654321',
                    'txnAmount' => (string) $amount,
                    'paymentMode' => 'UPI',
                ],
            ]),
        ]);
    }

    protected function fakePaytmInitiate(string $token = 'tok-123'): void
    {
        Http::fake([
            '*/theia/api/v1/initiateTransaction*' => Http::response([
                'head' => ['version' => 'v1'],
                'body' => [
                    'resultInfo' => ['resultStatus' => 'S', 'resultCode' => '0000', 'resultMsg' => 'Success'],
                    'txnToken' => $token,
                ],
            ]),
        ]);
    }

    protected function paytmCallbackPayload(GatewayTransaction $transaction, string $status = 'TXN_SUCCESS'): array
    {
        return $this->signed([
            'ORDERID' => $transaction->order_id,
            'TXNID' => '20261205111212800110168000000000001',
            'TXNAMOUNT' => (string) $transaction->amount,
            'STATUS' => $status,
            'RESPCODE' => '01',
            'RESPMSG' => 'Txn Success',
            'MID' => 'TESTMID0000000000001',
        ]);
    }
}
