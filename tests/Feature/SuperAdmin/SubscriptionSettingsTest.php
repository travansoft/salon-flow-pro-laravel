<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $this->assertSame('trava@okbank', $settings->paymentInstructions()['upi']['id']);
        $this->assertTrue($settings->paymentInstructions()['bank']['enabled']);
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

    public function test_upi_id_is_required_when_upi_is_enabled(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings(['upi_id' => '']));

        $response->assertSessionHasErrors('upi_id');
    }

    public function test_bank_details_are_required_when_bank_is_enabled(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings(['bank_holder' => '', 'bank_ifsc' => '']));

        $response->assertSessionHasErrors(['bank_holder', 'bank_ifsc']);
    }

    public function test_qr_image_is_stored_on_the_public_disk(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings([
            'upi_qr' => UploadedFile::fake()->image('qr.png', 200, 200)->size(200),
        ]));

        $response->assertSessionHasNoErrors();
        $path = app(PlatformSettingsService::class)->paymentInstructions()['upi']['qr_path'];
        $this->assertNotNull($path);
        $this->assertStringStartsWith('platform/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_qr_image_larger_than_one_megabyte_is_rejected(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings([
            'upi_qr' => UploadedFile::fake()->image('qr.png')->size(1500),
        ]));

        $response->assertSessionHasErrors('upi_qr');
    }

    public function test_qr_image_must_be_jpg_or_png(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', $this->validSettings([
            'upi_qr' => UploadedFile::fake()->create('qr.pdf', 50, 'application/pdf'),
        ]));

        $response->assertSessionHasErrors('upi_qr');
    }

    public function test_guest_is_redirected_to_login_for_settings(): void
    {
        $response = $this->getFromSuperAdmin('/subscription-settings');

        $response->assertRedirect($this->superAdminUrl('/login'));
    }
}
