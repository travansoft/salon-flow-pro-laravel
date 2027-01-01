<?php

namespace Tests\Integration\Marketing;

use App\Models\PlatformAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class SupportContactTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->actingAs(PlatformAdmin::factory()->create(['role' => PlatformAdmin::RoleOperations]), 'super_admin');
    }

    public function test_contacts_saved_in_the_panel_are_stored_and_shown_on_the_website(): void
    {
        $this->putToSuperAdmin('/marketing/website', [
            'enabled' => '1', 'support_phone' => '+91 98765 43210', 'support_email' => 'help@example.com',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('platform_settings', ['key' => 'mkt.website.support_email', 'value' => 'help@example.com']);

        $this->get('http://'.config('tenancy.main_domain').'/about')
            ->assertOk()
            ->assertSee('href="tel:+919876543210"', false)
            ->assertSee('mailto:help@example.com', false);
    }

    public function test_badly_formatted_contacts_are_rejected(): void
    {
        $this->putToSuperAdmin('/marketing/website', ['support_phone' => 'call us', 'support_email' => 'not-an-email'])
            ->assertSessionHasErrors(['support_phone', 'support_email']);
    }
}
