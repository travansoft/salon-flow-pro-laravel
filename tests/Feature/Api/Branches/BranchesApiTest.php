<?php

namespace Tests\Feature\Api\Branches;

use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpApiAdminUsers;
use Tests\TestCase;

class BranchesApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpApiAdminUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootAdminApi();
        $this->tenant->update(['max_branches' => 5]);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Downtown',
            'slug' => 'downtown',
            'invoice_prefix' => 'dt',
            'address' => '1 Main St',
            'phone' => '9999999999',
            'gst_state_code' => '32',
        ], $overrides);
    }

    public function test_owner_can_list_branches_with_limit_meta(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('GET', '/branches');

        $response->assertOk()
            ->assertJsonFragment(['id' => $this->branch->id])
            ->assertJsonStructure(['meta' => ['active_branch_count', 'branch_limit']]);
    }

    public function test_owner_can_create_branch_with_uppercased_prefix(): void
    {
        $response = $this->actingAsApi($this->owner)->apiJson('POST', '/branches', $this->payload());

        $response->assertCreated()->assertJsonPath('data.invoice_prefix', 'DT');
        $this->assertDatabaseHas('branches', ['tenant_id' => $this->tenant->id, 'slug' => 'downtown']);
    }

    public function test_create_validates_required_and_unique_fields(): void
    {
        $this->actingAsApi($this->owner)->apiJson('POST', '/branches', [])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'slug', 'invoice_prefix']);

        $this->actingAsApi($this->owner)->apiJson('POST', '/branches', $this->payload(['slug' => $this->branch->slug]))
            ->assertStatus(422)->assertJsonValidationErrors('slug');
    }

    public function test_owner_can_update_and_show_branch(): void
    {
        $this->actingAsApi($this->owner)->apiJson('PUT', "/branches/{$this->branch->id}", ['name' => 'Renamed'])
            ->assertOk()->assertJsonPath('data.name', 'Renamed');

        $this->actingAsApi($this->owner)->apiJson('GET', "/branches/{$this->branch->id}")
            ->assertOk()->assertJsonPath('data.name', 'Renamed');
    }

    public function test_owner_can_deactivate_branch(): void
    {
        $other = Branch::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($this->owner)->apiJson('DELETE', "/branches/{$other->id}")->assertOk();

        $this->assertFalse($other->fresh()->is_active);
    }

    public function test_unknown_branch_returns_404(): void
    {
        $this->actingAsApi($this->owner)->apiJson('GET', '/branches/999999')->assertNotFound();
    }

    public function test_role_without_permission_is_forbidden(): void
    {
        $frontDesk = $this->makeUserWithRole('FrontDesk', 'front1');

        $this->actingAsApi($frontDesk)->apiJson('GET', '/branches')->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('POST', '/branches', $this->payload())->assertForbidden();
    }

    public function test_guest_gets_unauthorized(): void
    {
        $this->apiJson('GET', '/branches')->assertUnauthorized();
    }
}
