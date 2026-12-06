<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class TenantViewPageTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
    }

    public function test_view_page_shows_all_tenant_info_read_only(): void
    {
        $plan = Plan::factory()->create(['name' => 'Studio']);
        $tenant = Tenant::factory()->create([
            'name' => 'Glow Salon',
            'legal_name' => 'Glow Beauty LLP',
            'phone' => '9876543210',
            'gst_number' => '29ABCDE1234F1Z5',
            'owner_email' => 'owner@glow.test',
            'plan_id' => $plan->id,
        ]);

        $response = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')->getFromSuperAdmin("/tenants/{$tenant->id}");

        $response->assertOk()
            ->assertSee('Glow Beauty LLP')
            ->assertSee('9876543210')
            ->assertSee('29ABCDE1234F1Z5')
            ->assertSee('owner@glow.test')
            ->assertSee('Studio');
    }

    public function test_every_form_control_on_view_page_lives_inside_a_modal(): void
    {
        $tenant = Tenant::factory()->create();

        $html = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')
            ->getFromSuperAdmin("/tenants/{$tenant->id}")
            ->getContent();

        $outsideModals = preg_replace('#<div class="modal".*?</form>\s*</div>\s*</div>\s*</div>#s', '', $html);
        $outsideModals = preg_replace('#<form action="[^"]*logout".*?</form>#s', '', $outsideModals);

        $this->assertStringNotContainsString('<input', $outsideModals);
        $this->assertStringNotContainsString('<select', $outsideModals);
        $this->assertStringContainsString('id="modalExtend"', $html);
        $this->assertStringContainsString('id="modalPayment"', $html);
    }

    public function test_view_page_links_to_edit_page(): void
    {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')->getFromSuperAdmin("/tenants/{$tenant->id}");

        $response->assertSee($this->superAdminUrl("/tenants/{$tenant->id}/edit"), false);
    }

    public function test_guest_is_redirected_from_view_page(): void
    {
        $tenant = Tenant::factory()->create();

        $this->getFromSuperAdmin("/tenants/{$tenant->id}")->assertRedirect($this->superAdminUrl('/login'));
    }
}
