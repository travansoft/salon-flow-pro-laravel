<?php

namespace Tests\Regression\SuperAdmin;

use App\Models\PlatformAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class LogoutRedirectsToAdminLoginFixTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    public function test_logout_on_main_domain_admin_path_no_longer_lands_on_404_root_login(): void
    {
        $this->setUpMainDomain();

        $response = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')->postToSuperAdminByPath('/logout');

        $this->assertStringEndsWith('/admin/login', $response->headers->get('Location'));
    }

    public function test_login_on_main_domain_admin_path_lands_on_admin_dashboard(): void
    {
        $this->setUpMainDomain();
        $admin = PlatformAdmin::factory()->create(['password' => 'secret123']);

        $response = $this->post($this->superAdminByPathUrl('/login'), ['username' => $admin->username, 'password' => 'secret123']);

        $this->assertStringEndsWith('/admin', $response->headers->get('Location'));
    }
}
