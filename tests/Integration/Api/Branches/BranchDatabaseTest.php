<?php

namespace Tests\Integration\Api\Branches;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class BranchDatabaseTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
        $this->tenant->update(['max_branches' => 5]);
    }

    public function test_created_branch_is_stored_for_the_tenant(): void
    {
        $this->actingAsApi($this->owner)->apiJson('POST', '/branches', [
            'name' => 'Airport', 'slug' => 'airport', 'invoice_prefix' => 'ap',
        ])->assertCreated();

        $this->assertDatabaseHas('branches', ['tenant_id' => $this->tenant->id, 'slug' => 'airport', 'invoice_prefix' => 'AP', 'is_active' => true]);
    }

    public function test_deactivating_keeps_the_row_and_hides_it_from_default_listing(): void
    {
        $id = $this->actingAsApi($this->owner)->apiJson('POST', '/branches', [
            'name' => 'Airport', 'slug' => 'airport', 'invoice_prefix' => 'ap',
        ])->json('data.id');

        $this->actingAsApi($this->owner)->apiJson('DELETE', "/branches/{$id}")->assertOk();

        $this->assertDatabaseHas('branches', ['id' => $id, 'is_active' => false]);
        $this->actingAsApi($this->owner)->apiJson('GET', '/branches')->assertJsonMissing(['slug' => 'airport']);
        $this->actingAsApi($this->owner)->apiJson('GET', '/branches?include_inactive=1')->assertJsonFragment(['slug' => 'airport']);
    }
}
