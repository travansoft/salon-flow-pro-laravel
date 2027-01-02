<?php

namespace Tests\Feature\Billing;

use App\Models\Client;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class BillPreviewTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
        $this->service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'price' => 1180, 'tax_rate' => 18]);
    }

    public function test_preview_returns_taxable_value_cgst_sgst_and_total_without_saving(): void
    {
        $response = $this->preview($this->userWithRole('Owner'), ['items' => [['service_id' => $this->service->id]]]);

        $response->assertOk()->assertJson([
            'taxable_amount' => '1000.00',
            'cgst_amount' => '90.00',
            'sgst_amount' => '90.00',
            'total' => '1180.00',
            'membership' => null,
        ]);
        $this->assertDatabaseCount('bills', 0);
        $this->assertDatabaseCount('clients', 0);
    }

    public function test_preview_does_not_create_a_client_from_a_new_phone_number(): void
    {
        $this->preview($this->userWithRole('Owner'), [
            'client_phone' => '9876543210',
            'items' => [['service_id' => $this->service->id]],
        ])->assertOk();

        $this->assertDatabaseCount('clients', 0);
    }

    public function test_inter_state_client_is_shown_igst(): void
    {
        $this->tenant->update(['gst_state_code' => '32']);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id, 'gst_number' => '29ABCDE1234F1Z5']);

        $this->preview($this->userWithRole('Owner'), [
            'client_id' => $client->id,
            'items' => [['service_id' => $this->service->id]],
        ])->assertOk()->assertJson(['igst_amount' => '180.00', 'cgst_amount' => '0.00']);
    }

    public function test_preview_requires_items(): void
    {
        $this->preview($this->userWithRole('Owner'), ['items' => []])->assertUnprocessable();
    }

    public function test_stylist_cannot_preview_a_bill(): void
    {
        $this->preview($this->userWithRole('Stylist'), ['items' => [['service_id' => $this->service->id]]])->assertForbidden();
    }

    public function test_guest_cannot_preview_a_bill(): void
    {
        $this->postJson($this->tenantUrl('/bills/preview'), ['items' => []])->assertUnauthorized();
    }

    /** @param array<string, mixed> $payload */
    private function preview(User $user, array $payload): TestResponse
    {
        return $this->actingAs($user)->postJson($this->tenantUrl('/bills/preview'), $payload);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);

        return $user;
    }
}
