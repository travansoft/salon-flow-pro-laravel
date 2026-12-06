<?php

namespace Tests\Regression\SuperAdmin;

use App\Models\PlatformAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class TenantViewModalReopensOnErrorFixTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    public function test_failed_modal_submission_reopens_the_same_modal_with_errors(): void
    {
        $this->setUpMainDomain();
        $tenant = Tenant::factory()->create();

        $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')
            ->from($this->superAdminUrl("/tenants/{$tenant->id}"))
            ->post($this->superAdminUrl("/tenants/{$tenant->id}/subscription/extend"), ['_modal' => 'modalExtend', 'days' => 0]);

        $response = $this->getFromSuperAdmin("/tenants/{$tenant->id}");

        $response->assertOk()->assertSee('getElementById("modalExtend")', false);
    }
}
