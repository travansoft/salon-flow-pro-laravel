<?php

namespace Tests\Feature\Api\Settings;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class SettingsApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
    }

    public function test_owner_can_view_settings(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('GET', '/settings');

        $response->assertOk()->assertJsonStructure(['data' => [
            'name', 'legal_name', 'gst_number', 'default_gst_rate', 'gst_inclusive', 'check_staff_availability', 'has_print_logo', 'has_ui_logo',
        ]]);
    }

    public function test_owner_can_update_gst_and_staff_availability(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('PUT', '/settings', [
            'legal_name' => 'Mejora Salon LLP',
            'default_gst_rate' => 12,
            'gst_inclusive' => false,
            'check_staff_availability' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.legal_name', 'Mejora Salon LLP')
            ->assertJsonPath('data.gst_inclusive', false)
            ->assertJsonPath('data.check_staff_availability', true)
            ->assertJsonPath('data.default_gst_rate', 12);
    }

    public function test_update_rejects_invalid_gst_number_and_rate(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('PUT', '/settings', [
            'gst_number' => 'BAD',
            'default_gst_rate' => 150,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['gst_number', 'default_gst_rate']);
    }

    public function test_role_without_settings_permission_gets_forbidden(): void
    {
        $stylist = $this->makeUserWithRole('Stylist', 'stylist1');

        $this->actingAsApi($stylist)->apiJson('GET', '/settings')->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('PUT', '/settings', ['gst_inclusive' => true])->assertForbidden();
    }

    public function test_guest_gets_unauthorized(): void
    {
        $this->apiJson('GET', '/settings')->assertUnauthorized();
    }
}
