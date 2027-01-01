<?php

namespace Tests\Integration\Payments;

use App\Models\PaymentGateway;
use App\Repositories\Contracts\PaymentGatewayRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentGatewayCredentialsStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_credentials_round_trip_but_are_never_stored_in_plain_text(): void
    {
        PaymentGateway::factory()->paytm()->create();

        $raw = (string) DB::table('payment_gateways')->value('credentials');

        $this->assertStringNotContainsString('TestKey123456789', $raw);
        $this->assertStringNotContainsString('TESTMID0000000000001', $raw);
        $this->assertSame('TestKey123456789', PaymentGateway::query()->firstOrFail()->credential('merchant_key'));
    }

    public function test_each_gateway_is_switched_on_and_off_independently(): void
    {
        PaymentGateway::factory()->paytm(true)->create();
        PaymentGateway::factory()->create(['code' => 'razorpay', 'name' => 'Razorpay', 'is_enabled' => false]);

        $repository = app(PaymentGatewayRepositoryInterface::class);

        $this->assertSame(['paytm'], $repository->enabled()->pluck('code')->all());
        $this->assertCount(2, $repository->all());
    }

    public function test_ensure_exists_creates_the_row_once(): void
    {
        $repository = app(PaymentGatewayRepositoryInterface::class);

        $first = $repository->ensureExists('paytm', 'Paytm');
        $second = $repository->ensureExists('paytm', 'Paytm');

        $this->assertTrue($first->is($second));
        $this->assertDatabaseCount('payment_gateways', 1);
        $this->assertFalse($first->is_enabled);
    }

    public function test_gateway_code_is_unique(): void
    {
        PaymentGateway::factory()->create(['code' => 'paytm']);

        $this->expectException(QueryException::class);

        PaymentGateway::factory()->create(['code' => 'paytm']);
    }

    public function test_old_bank_and_upi_settings_are_removed_by_the_cleanup_migration(): void
    {
        foreach (['payment_upi_id', 'payment_bank_ifsc', 'payment_note'] as $key) {
            DB::table('platform_settings')->insert(['key' => $key, 'value' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('platform_settings')->updateOrInsert(['key' => 'trial_days'], ['value' => '14', 'created_at' => now(), 'updated_at' => now()]);

        (require database_path('migrations/2026_12_05_200056_drop_manual_payment_settings.php'))->up();

        $this->assertDatabaseMissing('platform_settings', ['key' => 'payment_upi_id']);
        $this->assertDatabaseMissing('platform_settings', ['key' => 'payment_bank_ifsc']);
        $this->assertDatabaseMissing('platform_settings', ['key' => 'payment_note']);
        $this->assertDatabaseHas('platform_settings', ['key' => 'trial_days']);
    }
}
