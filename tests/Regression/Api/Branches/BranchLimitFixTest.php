<?php

namespace Tests\Regression\Api\Branches;

use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class BranchLimitFixTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
    }

    private function activeBranchCount(): int
    {
        return DB::table('branches')->where('tenant_id', $this->tenant->id)->where('is_active', true)->whereNull('deleted_at')->count();
    }

    public function test_branch_creation_is_blocked_at_the_plan_branch_limit(): void
    {
        $this->tenant->update(['max_branches' => $this->activeBranchCount()]);

        $this->actingAsApi($this->owner)->apiJson('POST', '/branches', [
            'name' => 'Extra', 'slug' => 'extra', 'invoice_prefix' => 'ex',
        ])->assertStatus(422)->assertJsonValidationErrors('limit');

        $this->assertDatabaseMissing('branches', ['slug' => 'extra']);
    }

    public function test_reactivating_an_inactive_branch_respects_the_plan_limit(): void
    {
        $inactive = Branch::factory()->create(['tenant_id' => $this->tenant->id, 'is_active' => false]);
        $this->tenant->update(['max_branches' => $this->activeBranchCount()]);

        $this->actingAsApi($this->owner)->apiJson('PUT', "/branches/{$inactive->id}", ['is_active' => true])
            ->assertStatus(422)->assertJsonValidationErrors('limit');

        $this->assertFalse($inactive->fresh()->is_active);
    }
}
