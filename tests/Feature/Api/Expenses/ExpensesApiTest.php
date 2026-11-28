<?php

namespace Tests\Feature\Api\Expenses;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ExpensesApiTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->branch = Branch::defaultForTenant($this->tenant->id);
        $this->seed(PermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);
        $this->assignToBranch($user);

        return $user;
    }

    /** @param array<string, mixed> $attributes */
    private function expense(array $attributes = []): Expense
    {
        return Expense::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'expense_date' => now()->format('Y-m-d'),
            ...$attributes,
        ]);
    }

    public function test_index_lists_expenses_with_total_and_pagination(): void
    {
        $owner = $this->userWithRole('Owner');
        $this->expense(['amount' => 100, 'description' => 'Tea']);
        $this->expense(['amount' => 50, 'description' => 'Soap']);

        $response = $this->actingAsApi($owner)->apiJson('GET', '/expenses?per_page=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total_amount', 150);
    }

    public function test_index_filters_by_search(): void
    {
        $owner = $this->userWithRole('Owner');
        $this->expense(['description' => 'Tea']);
        $this->expense(['description' => 'Soap']);

        $response = $this->actingAsApi($owner)->apiJson('GET', '/expenses?search=soap');

        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.description', 'Soap');
    }

    public function test_owner_can_create_expense_with_gst(): void
    {
        $owner = $this->userWithRole('Owner');

        $response = $this->actingAsApi($owner)->apiJson('POST', '/expenses', [
            'description' => 'Wax',
            'amount' => 1000,
            'gst_amount' => 180,
            'payment_method' => 'upi',
            'expense_date' => now()->format('Y-m-d'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.amount', 1180)
            ->assertJsonPath('data.base_amount', 1000)
            ->assertJsonPath('data.payment_method', 'upi');
    }

    public function test_create_validates_required_fields(): void
    {
        $owner = $this->userWithRole('Owner');

        $response = $this->actingAsApi($owner)->apiJson('POST', '/expenses', []);

        $response->assertStatus(422)->assertJsonValidationErrors(['description', 'amount', 'expense_date']);
    }

    public function test_show_returns_expense_and_404_for_missing(): void
    {
        $owner = $this->userWithRole('Owner');
        $expense = $this->expense();

        $this->actingAsApi($owner)->apiJson('GET', "/expenses/{$expense->id}")->assertOk()->assertJsonPath('data.id', $expense->id);
        $this->actingAsApi($owner)->apiJson('GET', '/expenses/999999')->assertNotFound();
    }

    public function test_owner_can_update_expense(): void
    {
        $owner = $this->userWithRole('Owner');
        $expense = $this->expense(['description' => 'Old']);

        $response = $this->actingAsApi($owner)->apiJson('PUT', "/expenses/{$expense->id}", ['description' => 'New']);

        $response->assertOk()->assertJsonPath('data.description', 'New');
    }

    public function test_owner_can_delete_expense(): void
    {
        $owner = $this->userWithRole('Owner');
        $expense = $this->expense();

        $this->actingAsApi($owner)->apiJson('DELETE', "/expenses/{$expense->id}")->assertOk();

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
    }

    public function test_director_can_view_but_not_create_edit_or_delete(): void
    {
        $director = $this->userWithRole('Director');
        $expense = $this->expense();

        $this->actingAsApi($director)->apiJson('GET', '/expenses')->assertOk();
        $this->actingAsApi($director)->apiJson('POST', '/expenses', ['description' => 'x', 'amount' => 5, 'expense_date' => now()->format('Y-m-d')])->assertForbidden();
        $this->actingAsApi($director)->apiJson('PUT', "/expenses/{$expense->id}", ['description' => 'y'])->assertForbidden();
        $this->actingAsApi($director)->apiJson('DELETE', "/expenses/{$expense->id}")->assertForbidden();
    }

    public function test_stylist_cannot_list_expenses(): void
    {
        $stylist = $this->userWithRole('Stylist');

        $this->actingAsApi($stylist)->apiJson('GET', '/expenses')->assertForbidden();
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson($this->apiUrl('/expenses'))->assertUnauthorized();
    }

    public function test_owner_can_manage_categories(): void
    {
        $owner = $this->userWithRole('Owner');

        $created = $this->actingAsApi($owner)->apiJson('POST', '/expense-categories', ['name' => 'Rent']);
        $created->assertCreated()->assertJsonPath('data.name', 'Rent');
        $id = $created->json('data.id');

        $this->actingAsApi($owner)->apiJson('PUT', "/expense-categories/{$id}", ['name' => 'Shop rent', 'is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->actingAsApi($owner)->apiJson('GET', '/expense-categories')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAsApi($owner)->apiJson('DELETE', "/expense-categories/{$id}")->assertOk();
    }

    public function test_duplicate_category_name_is_rejected(): void
    {
        $owner = $this->userWithRole('Owner');
        ExpenseCategory::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Rent']);

        $this->actingAsApi($owner)->apiJson('POST', '/expense-categories', ['name' => 'Rent'])
            ->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_director_cannot_create_category(): void
    {
        $director = $this->userWithRole('Director');

        $this->actingAsApi($director)->apiJson('POST', '/expense-categories', ['name' => 'Rent'])->assertForbidden();
    }
}
