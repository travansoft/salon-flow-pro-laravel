<?php

namespace Tests\Integration\Api\Expenses;

use App\Models\Branch;
use App\Models\ExpenseCategory;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ExpenseApiDatabaseTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->branch = Branch::defaultForTenant($this->tenant->id);
        $this->seed(PermissionSeeder::class);

        $this->owner = User::factory()->for($this->tenant)->create();
        $this->owner->assignRole('Owner');
        $this->assignToBranch($this->owner);
    }

    public function test_created_expense_is_stored_with_tenant_branch_and_creator(): void
    {
        $category = ExpenseCategory::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($this->owner)->apiJson('POST', '/expenses', [
            'description' => 'Towels',
            'amount' => 200,
            'gst_amount' => 10,
            'category_id' => $category->id,
            'expense_date' => '2026-11-01',
        ])->assertCreated();

        $this->assertDatabaseHas('expenses', [
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'created_by' => $this->owner->id,
            'category_id' => $category->id,
            'base_amount' => '200.00',
            'gst_amount' => '10.00',
            'amount' => '210.00',
            'payment_method' => 'cash',
        ]);
    }

    public function test_deleted_category_is_soft_deleted(): void
    {
        $category = ExpenseCategory::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($this->owner)->apiJson('DELETE', "/expense-categories/{$category->id}")->assertOk();

        $this->assertSoftDeleted('expense_categories', ['id' => $category->id]);
    }
}
