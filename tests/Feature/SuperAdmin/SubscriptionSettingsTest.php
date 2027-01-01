<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\SuperAdminActivityLog;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class SubscriptionSettingsTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
        Plan::factory()->create(['slug' => 'growth']);
    }

    /** @return array<string, mixed> */
    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'trial_days' => 21,
            'trial_plan_slug' => 'growth',
            'launch_offer_enabled' => 0, 'launch_offer_days' => 90, 'launch_offer_limit' => 10,
            'upi_enabled' => 1,
            'upi_id' => 'trava@okbank',
            'bank_enabled' => 1,
            'bank_holder' => 'Trava Soft',
            'bank_account_number' => '1234567890',
            'bank_ifsc' => 'HDFC0001234',
            'bank_name' => 'HDFC',
            'bank_branch' => 'Kochi',
            'bank_account_type' => 'Current',
            'payment_note' => 'Add your Salon ID in the remark',
        ], $overrides);
    }

    public function test_super_admin_can_view_settings(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/subscription-settings');

        $response->assertOk();
    }

    public function test_super_admin_can_save_settings(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings());

        $response->assertRedirect();
        $settings = app(PlatformSettingsService::class);
        $this->assertSame(21, $settings->trialDays());
    }

    public function test_trial_days_must_be_between_zero_and_365(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings(['trial_days' => 366]));

        $response->assertSessionHasErrors('trial_days');
    }

    public function test_zero_trial_days_is_accepted(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings(['trial_days' => 0]))->assertSessionHasNoErrors();

        $this->assertSame(0, app(PlatformSettingsService::class)->trialDays());
    }

    public function test_trial_plan_must_be_an_active_plan(): void
    {
        Plan::factory()->create(['slug' => 'dormant', 'is_active' => false]);

        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings(['trial_plan_slug' => 'dormant']));

        $response->assertSessionHasErrors('trial_plan_slug');
    }

    public function test_guest_is_redirected_to_login_for_settings(): void
    {
        $response = $this->getFromSuperAdmin('/subscription-settings');

        $response->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_operations_can_edit_trial_settings_and_the_change_is_recorded(): void
    {
        $operations = PlatformAdmin::factory()->create(['role' => 'operations']);

        $this->actingAs($operations, 'super_admin')->getFromSuperAdmin('/subscription-settings/edit')->assertOk()->assertSee('launch_offer_limit');
        $this->actingAs($operations, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings())->assertSessionHasNoErrors();

        $this->assertSame(21, app(PlatformSettingsService::class)->trialDays());
        $log = SuperAdminActivityLog::query()->where('action', 'subscription_settings.updated')->sole();
        $this->assertSame($operations->id, $log->platform_admin_id);
        $this->assertStringContainsString('trial_days 30 -> 21', $log->description);
        $this->assertNotNull($log->created_at);
    }

    public function test_guest_cannot_change_trial_settings(): void
    {
        $this->putToSuperAdmin('/subscription-settings', $this->validSettings())->assertRedirect();

        $this->assertSame(30, app(PlatformSettingsService::class)->trialDays());
    }
}
