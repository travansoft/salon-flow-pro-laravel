<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

class PaymentGatewaySeeder extends Seeder
{
    public function run(): void
    {
        $gateway = PaymentGateway::query()->firstOrNew(['code' => 'paytm']);

        if ($gateway->exists && $gateway->credentials !== null) {
            return;
        }

        $gateway->fill([
            'name' => 'Paytm',
            'is_enabled' => true,
            'mode' => 'test',
            'credentials' => [
                'merchant_id' => 'rJWzOr10770674724816',
                'merchant_key' => '5G_bfQt2WBgneX7_',
                'website' => 'WEBSTAGING',
            ],
        ])->save();
    }
}
