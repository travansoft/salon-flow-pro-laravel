<?php

namespace Tests\Regression\Api\Expenses;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ExpenseTenantIsolationFixTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->branch = Branch::defaultForTenant($this->tenant->id);
        $this->seed(PermissionSeeder::class);
    }

    private function owner(): User
    {
        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $this->assignToBranch($owner);

        return $owner;
    }

    public function test_expense_total_is_base_plus_gst_not_base_alone(): void
    {
        $owner = $this->owner();

        $response = $this->actingAsApi($owner)->apiJson('POST', '/expenses', [
            'description' => 'Equipment',
            'amount' => 100,
            'gst_amount' => 18,
            'expense_date' => now()->format('Y-m-d'),
        ]);

        $response->assertJsonPath('data.amount', 118);
        $this->actingAsApi($owner)->apiJson('GET', '/expenses')->assertJsonPath('meta.total_amount', 118);
    }

    public function test_another_tenants_category_cannot_be_attached_to_an_expense(): void
    {
        $owner = $this->owner();
        $foreignCategory = ExpenseCategory::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        $response = $this->actingAsApi($owner)->apiJson('POST', '/expenses', [
            'description' => 'Sneaky',
            'amount' => 10,
            'category_id' => $foreignCategory->id,
            'expense_date' => now()->format('Y-m-d'),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('category_id');
    }

    public function test_another_tenants_expense_returns_404(): void
    {
        $owner = $this->owner();
        $foreign = Expense::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        $this->actingAsApi($owner)->apiJson('GET', "/expenses/{$foreign->id}")->assertNotFound();
        $this->actingAsApi($owner)->apiJson('DELETE', "/expenses/{$foreign->id}")->assertNotFound();
    }
}
