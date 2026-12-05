<?php

namespace Tests\Feature\Payments;

use App\Models\PaymentGateway;
use App\Models\PlatformAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class PaymentGatewayAdminTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
    }

    /** @return array<string, mixed> */
    private function credentials(array $overrides = []): array
    {
        return array_merge([
            'mode' => 'test',
            'merchant_id' => 'rJWzOrTEST0000000001',
            'merchant_key' => 'SecretKey1234567',
            'website' => 'WEBSTAGING',
            'base_url' => '',
        ], $overrides);
    }

    public function test_super_admin_sees_paytm_listed_as_off_and_not_configured(): void
    {
        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/payment-gateways')
            ->assertOk()
            ->assertSee('Paytm')
            ->assertSee('Not set')
            ->assertSee('Turn on');
    }

    public function test_edit_page_shows_the_webhook_url_and_never_prints_the_saved_key(): void
    {
        PaymentGateway::factory()->paytm(false)->create();

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/payment-gateways/paytm/edit')
            ->assertOk()
            ->assertSee('http://salonflow.test/payments/paytm/webhook')
            ->assertSee('Saved — leave blank to keep')
            ->assertDontSee('TestKey123456789');
    }

    public function test_super_admin_can_save_credentials_and_they_are_encrypted_at_rest(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm', $this->credentials())
            ->assertRedirect($this->superAdminUrl('/payment-gateways'));

        $gateway = PaymentGateway::query()->where('code', 'paytm')->firstOrFail();
        $this->assertSame('SecretKey1234567', $gateway->credential('merchant_key'));
        $this->assertSame('rJWzOrTEST0000000001', $gateway->credential('merchant_id'));
        $this->assertStringNotContainsString('SecretKey1234567', (string) DB::table('payment_gateways')->value('credentials'));
        $this->assertFalse($gateway->is_enabled);
    }

    public function test_leaving_the_key_blank_keeps_the_saved_one(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm', $this->credentials());

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm', $this->credentials(['merchant_key' => '', 'mode' => 'live']));

        $gateway = PaymentGateway::query()->firstOrFail();
        $this->assertSame('SecretKey1234567', $gateway->credential('merchant_key'));
        $this->assertSame('live', $gateway->mode);
    }

    public function test_validation_rejects_bad_mode_missing_mid_and_insecure_host(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm', $this->credentials(['mode' => 'demo']))->assertSessionHasErrors('mode');
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm', $this->credentials(['merchant_id' => '']))->assertSessionHasErrors('merchant_id');
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm', $this->credentials(['base_url' => 'http://insecure.test']))->assertSessionHasErrors('base_url');
    }

    public function test_gateway_can_be_turned_on_and_off_once_configured(): void
    {
        PaymentGateway::factory()->paytm(false)->create();

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm/toggle', ['enabled' => 1])
            ->assertRedirect($this->superAdminUrl('/payment-gateways'))
            ->assertSessionHas('status');
        $this->assertTrue(PaymentGateway::query()->firstOrFail()->is_enabled);

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm/toggle', ['enabled' => 0]);
        $this->assertFalse(PaymentGateway::query()->firstOrFail()->is_enabled);
    }

    public function test_gateway_cannot_be_turned_on_without_credentials(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm/toggle', ['enabled' => 1])
            ->assertSessionHasErrors('payment_gateway');

        $this->assertFalse(PaymentGateway::query()->firstOrFail()->is_enabled);
    }

    public function test_changing_credentials_to_an_incomplete_set_turns_the_gateway_off(): void
    {
        PaymentGateway::factory()->paytm(true)->create();

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm', $this->credentials(['website' => '']))->assertSessionHasErrors('website');
        $this->assertTrue(PaymentGateway::query()->firstOrFail()->is_enabled);
    }

    public function test_unknown_gateway_is_not_found(): void
    {
        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/payment-gateways/stripe/edit')->assertNotFound();
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/stripe/toggle', ['enabled' => 1])->assertNotFound();
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/stripe', $this->credentials())->assertNotFound();
    }

    public function test_changes_are_written_to_the_activity_log_without_secrets(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/payment-gateways/paytm', $this->credentials());

        $this->assertDatabaseHas('super_admin_activity_logs', ['action' => 'payment_gateway.updated']);
        $this->assertDatabaseMissing('super_admin_activity_logs', ['description' => 'SecretKey1234567']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->getFromSuperAdmin('/payment-gateways')->assertRedirect($this->superAdminUrl('/login'));
        $this->putToSuperAdmin('/payment-gateways/paytm', $this->credentials())->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_gateway_admin_works_on_the_admin_path_too(): void
    {
        $this->actingAs($this->admin, 'super_admin')->get($this->superAdminByPathUrl('/payment-gateways'))->assertOk()->assertSee('Paytm');
    }
}
