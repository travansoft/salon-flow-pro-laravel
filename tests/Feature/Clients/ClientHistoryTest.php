<?php

namespace Tests\Feature\Clients;

use App\Models\Bill;
use App\Models\BillLineItem;
use App\Models\Branch;
use App\Models\Client;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\Concerns\SetsUpBillingApi;
use Tests\TestCase;

class ClientHistoryTest extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase, SetsUpBillingApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBillingApi();
    }

    private function bill(Client $client, Service $service, StaffProfile $staff, float $price, string $date): void
    {
        $bill = Bill::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'client_id' => $client->id,
            'prices_include_gst' => false,
            'created_at' => $date,
        ]);

        BillLineItem::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'bill_id' => $bill->id,
            'service_id' => $service->id,
            'staff_profile_id' => $staff->id,
            'description' => $service->name,
            'quantity' => 1,
            'unit_price' => $price,
            'line_total' => $price,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'igst_amount' => 0,
        ]);
    }

    public function test_api_show_returns_history_with_price_change_and_favourites(): void
    {
        $owner = $this->userWithRole('Owner');
        [$haircut, $staff] = $this->serviceWithStaff(500);
        $client = $this->client();

        $this->bill($client, $haircut, $staff, 500, '2026-01-01 10:00:00');
        $this->bill($client, $haircut, $staff, 600, '2026-02-01 10:00:00');
        $this->bill($client, $haircut, $staff, 550, '2026-03-01 10:00:00');

        $response = $this->actingAsApi($owner)->apiJson('GET', "/clients/{$client->id}");

        $response->assertOk()
            ->assertJsonCount(3, 'data.history')
            ->assertJsonPath('data.history.0.price_change', 'down')
            ->assertJsonPath('data.history.0.previous_price', 600)
            ->assertJsonPath('data.history.0.unit_price', 550)
            ->assertJsonPath('data.history.1.price_change', 'up')
            ->assertJsonPath('data.history.2.price_change', null)
            ->assertJsonPath('data.history.2.previous_price', null)
            ->assertJsonPath('data.history.0.staff_name', $staff->name)
            ->assertJsonPath('data.favourite_services.0.name', $haircut->name)
            ->assertJsonPath('data.favourite_services.0.count', 3);
    }

    public function test_cancelled_bills_are_left_out_of_history(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff();
        $client = $this->client();
        $this->bill($client, $service, $staff, 500, '2026-01-01 10:00:00');
        DB::table('bills')->where('client_id', $client->id)->update(['status' => Bill::StatusVoid]);

        $this->actingAsApi($owner)->apiJson('GET', "/clients/{$client->id}")->assertJsonCount(0, 'data.history');
    }

    public function test_history_spans_every_branch_the_user_can_access(): void
    {
        $owner = $this->userWithRole('Owner');
        $secondBranch = Branch::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->assignToBranch($owner, $secondBranch);
        [$service, $staff] = $this->serviceWithStaff();
        $client = $this->client();
        $this->bill($client, $service, $staff, 500, '2026-01-01 10:00:00');

        $otherBill = Bill::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $secondBranch->id, 'client_id' => $client->id, 'prices_include_gst' => false]);
        BillLineItem::factory()->create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $secondBranch->id, 'bill_id' => $otherBill->id,
            'description' => 'Facial', 'unit_price' => 300, 'line_total' => 300, 'quantity' => 1,
            'cgst_amount' => 0, 'sgst_amount' => 0, 'igst_amount' => 0,
        ]);

        $this->actingAsApi($owner)->apiJson('GET', "/clients/{$client->id}")->assertJsonCount(2, 'data.history');
    }

    public function test_client_search_matches_by_name_or_phone(): void
    {
        $owner = $this->userWithRole('Owner');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Meera Nair', 'phone' => '9876501234']);
        Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Other Person', 'phone' => '9000000000']);

        $this->actingAsApi($owner)->apiJson('GET', '/clients?search=meera')->assertJsonCount(1, 'data');
        $this->actingAsApi($owner)->apiJson('GET', '/clients?search=98765')->assertJsonPath('data.0.id', $client->id);
        $this->actingAsApi($owner)->apiJson('GET', '/clients?search=%2B91%2098765')->assertJsonPath('data.0.id', $client->id);
    }

    public function test_web_client_page_shows_history_and_price_change(): void
    {
        $owner = $this->userWithRole('Owner');
        [$service, $staff] = $this->serviceWithStaff();
        $client = $this->client();
        $this->bill($client, $service, $staff, 500, '2026-01-01 10:00:00');
        $this->bill($client, $service, $staff, 650, '2026-02-01 10:00:00');

        $response = $this->actingAs($owner)->getFromTenant("/clients/{$client->id}");

        $response->assertOk()->assertSee($service->name)->assertSee('was ₹500.00', false)->assertSee($staff->name);
    }

    public function test_user_without_clients_view_cannot_see_history(): void
    {
        $client = $this->client();
        $user = User::factory()->for($this->tenant)->create();
        $this->assignToBranch($user);

        $this->actingAsApi($user)->apiJson('GET', "/clients/{$client->id}")->assertForbidden();
    }
}
