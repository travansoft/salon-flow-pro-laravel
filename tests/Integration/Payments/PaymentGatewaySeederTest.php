<?php

namespace Tests\Integration\Payments;

use App\Models\PaymentGateway;
use Database\Seeders\PaymentGatewaySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentGatewaySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_enables_paytm_in_sandbox_with_test_credentials(): void
    {
        $this->seed(PaymentGatewaySeeder::class);

        $gateway = PaymentGateway::query()->where('code', 'paytm')->firstOrFail();

        $this->assertTrue($gateway->is_enabled);
        $this->assertSame('test', $gateway->mode);
        $this->assertSame('WEBSTAGING', $gateway->credential('website'));
        $this->assertNotNull($gateway->credential('merchant_id'));
        $this->assertNotNull($gateway->credential('merchant_key'));
    }

    public function test_seeder_does_not_overwrite_credentials_already_configured(): void
    {
        PaymentGateway::factory()->paytm(false)->create(['mode' => 'live']);

        $this->seed(PaymentGatewaySeeder::class);

        $gateway = PaymentGateway::query()->where('code', 'paytm')->firstOrFail();
        $this->assertFalse($gateway->is_enabled);
        $this->assertSame('live', $gateway->mode);
        $this->assertSame('TESTMID0000000000001', $gateway->credential('merchant_id'));
    }
}
