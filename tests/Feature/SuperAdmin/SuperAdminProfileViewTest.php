<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\PlatformAdmin;
use App\Models\SuperAdminActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class SuperAdminProfileViewTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create(['name' => 'Asha Menon', 'email' => 'asha@trava.test', 'password' => Hash::make('oldpass')]);
    }

    public function test_profile_page_shows_account_info_with_links_and_no_controls(): void
    {
        SuperAdminActivityLog::factory()->create(['platform_admin_id' => $this->admin->id, 'description' => 'Created tenant Rose Spa']);

        $html = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/profile')
            ->assertOk()
            ->assertSee('Asha Menon')
            ->assertSee('asha@trava.test')
            ->assertSee('Created tenant Rose Spa')
            ->assertSee($this->superAdminUrl('/profile/edit'), false)
            ->assertSee($this->superAdminUrl('/profile/password'), false)
            ->getContent();

        $withoutLogout = preg_replace('#<form action="[^"]*logout".*?</form>#s', '', $html);

        $this->assertStringNotContainsString('<input', $withoutLogout);
        $this->assertStringNotContainsString('<select', $withoutLogout);
        $this->assertStringNotContainsString('<textarea', $withoutLogout);
    }

    public function test_profile_page_does_not_list_other_admins_activity(): void
    {
        SuperAdminActivityLog::factory()->create(['platform_admin_id' => PlatformAdmin::factory()->create()->id, 'description' => 'Someone elses action']);

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/profile');

        $response->assertDontSee('Someone elses action');
    }

    public function test_edit_page_has_details_fields_but_no_password_fields(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/profile/edit');

        $response->assertOk()->assertSee('name="username"', false)->assertDontSee('name="password"', false);
    }

    public function test_password_page_renders(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/profile/password');

        $response->assertOk()->assertSee('name="current_password"', false);
    }

    public function test_password_can_be_changed_with_correct_current_password(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/profile/password', [
            'current_password' => 'oldpass',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);

        $response->assertRedirect($this->superAdminUrl('/profile'));
        $this->assertTrue(Hash::check('newpass123', $this->admin->refresh()->password));
    }

    public function test_password_change_rejects_wrong_current_password(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/profile/password', [
            'current_password' => 'wrong',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('oldpass', $this->admin->refresh()->password));
    }

    public function test_password_change_rejects_mismatched_confirmation(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/profile/password', [
            'current_password' => 'oldpass',
            'password' => 'newpass123',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_guest_is_redirected_from_all_profile_pages(): void
    {
        foreach (['/profile', '/profile/edit', '/profile/password'] as $uri) {
            $this->getFromSuperAdmin($uri)->assertRedirect($this->superAdminUrl('/login'));
        }
    }

    public function test_profile_update_redirects_to_view_page(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/profile', [
            'name' => 'Renamed',
            'username' => $this->admin->username,
        ]);

        $response->assertRedirect($this->superAdminUrl('/profile'));
    }
}
