<?php

namespace Tests\Integration\Clients;

use App\Models\Bill;
use App\Models\Client;
use App\Models\Tenant;
use App\Services\BranchContext;
use App\Services\ClientDuplicateService;
use App\Services\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class ClientPhoneUniquenessTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->setUpBranch();
        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->branch);
    }

    public function test_database_rejects_a_second_active_client_with_the_same_phone(): void
    {
        Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '9000000001']);

        $this->expectException(QueryException::class);

        Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '9000000001']);
    }

    public function test_same_phone_is_allowed_in_another_tenant(): void
    {
        Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '9000000001']);
        $other = Tenant::factory()->create();

        Client::factory()->create(['tenant_id' => $other->id, 'phone' => '9000000001']);

        $this->assertSame(2, DB::table('clients')->where('phone', '9000000001')->count());
    }

    public function test_soft_deleted_client_frees_the_phone(): void
    {
        $old = Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '9000000001']);
        $old->delete();

        Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '9000000001']);

        $this->assertSame(2, DB::table('clients')->where('phone', '9000000001')->count());
    }

    public function test_phone_is_normalized_when_saved(): void
    {
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '+91 90000-00002']);

        $this->assertSame('9000000002', $client->fresh()->phone);
    }

    public function test_merge_moves_bills_to_the_oldest_record_and_soft_deletes_the_rest(): void
    {
        DB::statement('DROP INDEX clients_tenant_id_phone_unique');
        $keeper = Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Asha Nair', 'phone' => '9000000003']);
        $duplicate = Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => ' asha  nair', 'phone' => '9000000003']);
        $other = Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Different Name', 'phone' => '9000000003']);
        $bill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'client_id' => $duplicate->id]);

        $service = app(ClientDuplicateService::class);
        $groups = $service->autoMergeableGroups();
        $this->assertCount(1, $groups);

        $service->merge($groups->first());

        $this->assertSame($keeper->id, $bill->fresh()->client_id);
        $this->assertSoftDeleted('clients', ['id' => $duplicate->id]);
        $this->assertNotSoftDeleted('clients', ['id' => $other->id]);
    }

    public function test_find_command_reports_duplicate_groups(): void
    {
        DB::statement('DROP INDEX clients_tenant_id_phone_unique');
        Client::factory()->count(2)->create(['tenant_id' => $this->tenant->id, 'phone' => '9000000004']);

        $this->artisan('clients:find-duplicate-phones')
            ->expectsOutputToContain('1 duplicate phone group(s)')
            ->assertSuccessful();
    }

    public function test_merge_command_dry_run_changes_nothing(): void
    {
        DB::statement('DROP INDEX clients_tenant_id_phone_unique');
        Client::factory()->count(2)->create(['tenant_id' => $this->tenant->id, 'name' => 'Same', 'phone' => '9000000005']);

        $this->artisan('clients:merge-duplicates --dry-run')->assertSuccessful();

        $this->assertSame(2, Client::query()->where('phone', '9000000005')->count());
    }
}
