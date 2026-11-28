<?php

namespace Tests\Regression\Api\Settings;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class SettingsPartialUpdateFixTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    public function test_updating_one_flag_does_not_wipe_the_other_gst_settings_or_logos(): void
    {
        $this->bootAdminApi();
        $this->tenant->update([
            'gst_inclusive' => false,
            'default_gst_rate' => 12,
            'ui_logo' => 'data:image/png;base64,AAAA',
        ]);

        $this->actingAsApi($this->owner)->apiJson('PUT', '/settings', ['check_staff_availability' => true])->assertOk();

        $tenant = $this->tenant->fresh();
        $this->assertFalse($tenant->gst_inclusive);
        $this->assertSame('12.00', $tenant->default_gst_rate);
        $this->assertSame('data:image/png;base64,AAAA', $tenant->ui_logo);
        $this->assertTrue($tenant->check_staff_availability);
    }

    public function test_logo_can_be_removed_explicitly(): void
    {
        $this->bootAdminApi();
        $this->tenant->update(['print_logo' => 'data:image/png;base64,AAAA']);

        $this->actingAsApi($this->owner)->apiJson('PUT', '/settings', ['remove_print_logo' => true])
            ->assertOk()->assertJsonPath('data.has_print_logo', false);
    }
}
