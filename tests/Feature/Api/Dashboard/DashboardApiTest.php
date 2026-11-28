<?php

namespace Tests\Feature\Api\Dashboard;

use App\Models\Bill;
use App\Models\BillDraft;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class DashboardApiTest extends TestCase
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

    public function test_owner_gets_dashboard_summary_for_today(): void
    {
        $owner = $this->userWithRole('Owner');
        Bill::factory()->paid()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'total' => 700]);

        $response = $this->actingAsApi($owner)->apiJson('GET', '/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'period', 'from', 'to', 'revenue', 'bill_count', 'customer_count', 'average_bill', 'pending_payments',
                'daily', 'payment_mix', 'top_services', 'low_stock_count', 'drafts',
            ])
            ->assertJsonPath('period', 'today')
            ->assertJsonPath('revenue', 700)
            ->assertJsonPath('bill_count', 1);
    }

    public function test_week_and_month_periods_are_accepted(): void
    {
        $owner = $this->userWithRole('Owner');

        $this->actingAsApi($owner)->apiJson('GET', '/dashboard?period=week')->assertOk()->assertJsonPath('period', 'week');
        $this->actingAsApi($owner)->apiJson('GET', '/dashboard?period=month')->assertOk()->assertJsonPath('period', 'month');
    }

    public function test_invalid_period_is_rejected(): void
    {
        $owner = $this->userWithRole('Owner');

        $response = $this->actingAsApi($owner)->apiJson('GET', '/dashboard?period=decade');

        $response->assertStatus(422)->assertJsonValidationErrors('period');
    }

    public function test_custom_period_requires_dates(): void
    {
        $owner = $this->userWithRole('Owner');

        $response = $this->actingAsApi($owner)->apiJson('GET', '/dashboard?period=custom');

        $response->assertStatus(422)->assertJsonValidationErrors(['from', 'to']);
    }

    public function test_front_desk_sees_their_own_drafts(): void
    {
        $frontDesk = $this->userWithRole('FrontDesk');
        BillDraft::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $frontDesk->id,
            'client_name' => 'Anita',
        ]);

        $response = $this->actingAsApi($frontDesk)->apiJson('GET', '/dashboard');

        $response->assertOk()->assertJsonPath('drafts.0.client_name', 'Anita');
    }

    public function test_stylist_cannot_view_dashboard(): void
    {
        $stylist = $this->userWithRole('Stylist');

        $this->actingAsApi($stylist)->apiJson('GET', '/dashboard')->assertForbidden();
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson($this->apiUrl('/dashboard'))->assertUnauthorized();
    }
}
