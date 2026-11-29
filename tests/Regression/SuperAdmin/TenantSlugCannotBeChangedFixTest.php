<?php

namespace Tests\Regression\SuperAdmin;

use App\Models\PlatformAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class TenantSlugCannotBeChangedFixTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    public function test_tenant_slug_cannot_be_changed_through_the_update_request(): void
    {
        $this->setUpMainDomain();
        $admin = PlatformAdmin::factory()->create();
        $tenant = Tenant::factory()->create(['slug' => 'stableid', 'subdomain' => 'stableid']);

        $this->actingAs($admin, 'super_admin')->putToSuperAdmin("/tenants/{$tenant->id}", [
            'name' => $tenant->name,
            'slug' => 'hijacked',
            'subdomain' => 'hijacked',
        ]);

        $tenant->refresh();
        $this->assertSame('stableid', $tenant->slug);
        $this->assertSame('stableid', $tenant->subdomain);
    }
}
