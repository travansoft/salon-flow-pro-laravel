<?php

namespace Tests\Unit\Subscriptions;

use App\Models\Tenant;
use App\Services\SalonRegistrationService;
use Tests\TestCase;

class SalonLoginUrlTest extends TestCase
{
    public function test_login_url_is_main_domain_slash_salon_slug_slash_login(): void
    {
        config(['tenancy.main_domain' => 'salonflow.test']);
        $tenant = new Tenant(['slug' => 'glowstudio', 'subdomain' => 'glowstudio']);

        $url = app(SalonRegistrationService::class)->loginUrl($tenant);

        $this->assertMatchesRegularExpression('#^http://salonflow\.test(:\d+)?/glowstudio/login$#', $url);
    }

    public function test_login_url_never_uses_the_tenant_subdomain(): void
    {
        config(['tenancy.main_domain' => 'salonflow.test']);
        $tenant = new Tenant(['slug' => 'glowstudio', 'subdomain' => 'glowsub']);

        $url = app(SalonRegistrationService::class)->loginUrl($tenant);

        $this->assertStringNotContainsString('glowsub', $url);
    }
}
