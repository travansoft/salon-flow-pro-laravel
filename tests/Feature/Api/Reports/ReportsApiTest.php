<?php

namespace Tests\Feature\Api\Reports;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Branch;
use App\Models\Expense;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ReportsApiTest extends TestCase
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

    public function test_owner_gets_sales_report(): void
    {
        $owner = $this->userWithRole('Owner');
        Bill::factory()->paid()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 500]);

        $response = $this->actingAsApi($owner)->apiJson('GET', '/reports/sales?period=month');

        $response->assertOk()
            ->assertJsonStructure(['from', 'to', 'total_revenue', 'bill_count', 'net_amount', 'payment_mix', 'top_services', 'staff_performance', 'expenses_by_category', 'daily'])
            ->assertJsonPath('total_revenue', 500);
    }

    public function test_sales_report_rejects_inverted_range(): void
    {
        $owner = $this->userWithRole('Owner');

        $response = $this->actingAsApi($owner)->apiJson('GET', '/reports/sales?from=2026-10-05&to=2026-10-01');

        $response->assertStatus(422)->assertJsonValidationErrors('to');
    }

    public function test_day_book_returns_entries_and_balances(): void
    {
        $owner = $this->userWithRole('Owner');
        $bill = Bill::factory()->paid()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 800]);
        BillPayment::factory()->create(['tenant_id' => $this->tenant->id, 'bill_id' => $bill->id, 'method' => 'upi', 'amount' => 800]);
        Expense::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'description' => 'Tea',
            'payment_method' => 'cash',
            'amount' => 120,
            'expense_date' => now()->format('Y-m-d'),
        ]);

        $response = $this->actingAsApi($owner)->apiJson('GET', '/reports/day-book');

        $response->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('closing.upi', 800)
            ->assertJsonPath('closing.cash', -120)
            ->assertJsonPath('totals.upi.in', 800);
    }

    public function test_expense_summary_groups_by_category(): void
    {
        $owner = $this->userWithRole('Owner');
        Expense::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'amount' => 250,
            'expense_date' => now()->format('Y-m-d'),
        ]);

        $response = $this->actingAsApi($owner)->apiJson('GET', '/reports/expense-summary');

        $response->assertOk()->assertJsonPath('total', 250)->assertJsonPath('count', 1);
    }

    public function test_gst_report_returns_totals_for_month(): void
    {
        $owner = $this->userWithRole('Owner');

        $response = $this->actingAsApi($owner)->apiJson('GET', '/reports/gst?month='.now()->format('Y-m'));

        $response->assertOk()->assertJsonStructure(['month', 'totals' => ['taxable', 'cgst', 'sgst', 'igst', 'tax', 'total'], 'rate_summary', 'invoices']);
    }

    public function test_gst_report_rejects_bad_month(): void
    {
        $owner = $this->userWithRole('Owner');

        $this->actingAsApi($owner)->apiJson('GET', '/reports/gst?month=nope')->assertStatus(422)->assertJsonValidationErrors('month');
    }

    public function test_owner_can_view_consolidated_report(): void
    {
        $owner = $this->userWithRole('Owner');

        $this->actingAsApi($owner)->apiJson('GET', '/reports/consolidated?period=week')
            ->assertOk()
            ->assertJsonPath('period', 'week');
    }

    public function test_front_desk_cannot_view_consolidated_but_can_view_sales(): void
    {
        $frontDesk = $this->userWithRole('FrontDesk');

        $this->actingAsApi($frontDesk)->apiJson('GET', '/reports/consolidated')->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('GET', '/reports/sales')->assertOk();
    }

    public function test_stylist_cannot_view_any_report(): void
    {
        $stylist = $this->userWithRole('Stylist');

        foreach (['/reports/sales', '/reports/day-book', '/reports/gst', '/reports/expense-summary'] as $uri) {
            $this->actingAsApi($stylist)->apiJson('GET', $uri)->assertForbidden();
        }
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson($this->apiUrl('/reports/sales'))->assertUnauthorized();
    }
}
