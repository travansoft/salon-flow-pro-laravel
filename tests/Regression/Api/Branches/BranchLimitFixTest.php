<?php

namespace Tests\Regression\Api\Branches;

use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_branch_creation_is_blocked_at_the_plan_branch_limit(): void
    {
        $this->tenant->update(['max_branches' => Branch::where('tenant_id', $this->tenant->id)->active()->count()]);

        $this->actingAsApi($this->owner)->apiJson('POST', '/branches', [
            'name' => 'Extra', 'slug' => 'extra', 'invoice_prefix' => 'ex',
        ])->assertStatus(422)->assertJsonValidationErrors('limit');

        $this->assertDatabaseMissing('branches', ['slug' => 'extra']);
    }

    public function test_reactivating_an_inactive_branch_respects_the_plan_limit(): void
    {
        $inactive = Branch::factory()->create(['tenant_id' => $this->tenant->id, 'is_active' => false]);
        $this->tenant->update(['max_branches' => Branch::where('tenant_id', $this->tenant->id)->active()->count()]);

        $this->actingAsApi($this->owner)->apiJson('PUT', "/branches/{$inactive->id}", ['is_active' => true])
            ->assertStatus(422)->assertJsonValidationErrors('limit');

        $this->assertFalse($inactive->fresh()->is_active);
    }
}
