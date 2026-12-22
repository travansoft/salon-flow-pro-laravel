<?php

namespace Tests\Unit\Staff;

use App\Models\Designation;
use App\Services\StaffService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class StaffServiceOwnerFlagTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    public function test_create_persists_the_owner_flag(): void
    {
        $this->setUpTenant();
        app(TenantContext::class)->set($this->tenant);
        $designation = Designation::factory()->create(['tenant_id' => $this->tenant->id]);

        $profile = app(StaffService::class)->create(['name' => 'Mejora', 'designation_id' => $designation->id, 'is_owner' => true]);

        $this->assertTrue($profile->fresh()->is_owner);
    }

    public function test_owner_flag_defaults_to_false(): void
    {
        $this->setUpTenant();
        app(TenantContext::class)->set($this->tenant);
        $designation = Designation::factory()->create(['tenant_id' => $this->tenant->id]);

        $profile = app(StaffService::class)->create(['name' => 'Asha', 'designation_id' => $designation->id]);

        $this->assertFalse($profile->fresh()->is_owner);
    }
}
