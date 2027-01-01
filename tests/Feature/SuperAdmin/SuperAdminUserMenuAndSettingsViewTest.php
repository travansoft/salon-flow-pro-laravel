<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class SuperAdminUserMenuAndSettingsViewTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create(['name' => 'Asha Menon']);
    }

    public function test_topbar_menu_shows_name_profile_password_and_logout(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/');

        $response->assertOk()
            ->assertSee('Asha Menon')
            ->assertSee('Platform administrator')
            ->assertSee('My profile')
            ->assertSee('Change password')
            ->assertSee($this->superAdminUrl('/profile'), false)
            ->assertSee($this->superAdminUrl('/profile/password'), false)
            ->assertSee('Logout');
    }

    public function test_logout_redirects_to_super_admin_login_on_admin_host(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/logout');

        $response->assertRedirect($this->superAdminUrl('/login'));
        $this->assertGuest('super_admin');
    }

    public function test_logout_via_path_host_redirects_to_admin_login_path_not_root_login(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdminByPath('/logout');

        $response->assertRedirect($this->superAdminByPathUrl('/login'));
    }

    public function test_settings_page_is_read_only_with_edit_link(): void
    {
        Plan::factory()->create(['slug' => 'growth', 'name' => 'Growth']);
        $html = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/subscription-settings')
            ->assertOk()
            ->assertSee('Default trial days')
            ->assertSee($this->superAdminUrl('/subscription-settings/edit'), false)
            ->getContent();

        $withoutMenu = preg_replace('#<form action="[^"]*logout".*?</form>#s', '', $html);

        $this->assertStringNotContainsString('<input', $withoutMenu);
        $this->assertStringNotContainsString('<select', $withoutMenu);
    }

    public function test_settings_edit_page_has_form_fields(): void
    {
        Plan::factory()->create(['slug' => 'growth']);

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/subscription-settings/edit');

        $response->assertOk()->assertSee('name="trial_days"', false);
    }

    public function test_settings_update_redirects_to_view_page(): void
    {
        Plan::factory()->create(['slug' => 'growth']);

        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', ['trial_days' => 14, 'trial_plan_slug' => 'growth', 'launch_offer_enabled' => 0, 'launch_offer_days' => 90, 'launch_offer_limit' => 10]);

        $response->assertRedirect($this->superAdminUrl('/subscription-settings'));
    }

    public function test_guest_is_redirected_from_settings_pages(): void
    {
        foreach (['/subscription-settings', '/subscription-settings/edit'] as $uri) {
            $this->getFromSuperAdmin($uri)->assertRedirect($this->superAdminUrl('/login'));
        }
    }
}
