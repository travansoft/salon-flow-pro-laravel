<?php

namespace Tests\Integration\SuperAdmin;

use App\Models\PlatformAdmin;
use App\Models\SuperAdminActivityLog;
use App\Repositories\Contracts\SuperAdminActivityLogRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminActivityLogRecentForTest extends TestCase
{
    use RefreshDatabase;

    public function test_recent_for_returns_only_that_admins_latest_entries_up_to_limit(): void
    {
        $admin = PlatformAdmin::factory()->create();
        SuperAdminActivityLog::factory()->count(3)->create(['platform_admin_id' => $admin->id]);
        SuperAdminActivityLog::factory()->create(['platform_admin_id' => PlatformAdmin::factory()->create()->id]);

        $logs = app(SuperAdminActivityLogRepositoryInterface::class)->recentFor($admin->id, 2);

        $this->assertCount(2, $logs);
        $this->assertTrue($logs->every(fn (SuperAdminActivityLog $log): bool => $log->platform_admin_id === $admin->id));
    }
}
