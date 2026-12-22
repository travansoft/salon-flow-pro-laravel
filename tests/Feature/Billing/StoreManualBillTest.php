<?php

namespace Tests\Feature\Billing;

use App\Models\Client;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesEligibleStaff;
use Tests\TestCase;

class StoreManualBillTest extends TestCase
{
    use ActsAsTenant, CreatesEligibleStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
    }

    public function test_front_desk_can_create_and_settle_a_bill_with_an_eligible_staff_member(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'price' => 500]);
        $staffProfile = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $service->staff()->sync([$staffProfile->id]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'items' => [
                [
                    'description' => $service->name,
                    'service_id' => $service->id,
                    'staff_profile_id' => $staffProfile->id,
                    'unit_price' => 500,
                ],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('bill_line_items', [
            'service_id' => $service->id,
            'staff_profile_id' => $staffProfile->id,
        ]);
        $this->assertDatabaseHas('bill_payments', [
            'method' => 'upi',
        ]);
    }

    public function test_counter_can_bill_a_consultation_priced_service_at_a_rate_different_from_the_catalogue_price(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price' => 1500,
            'tax_rate' => 0,
            'requires_rate_confirmation' => true,
        ]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'items' => [
                [
                    'description' => $service->name,
                    'service_id' => $service->id,
                    'staff_profile_id' => $this->eligibleStaffFor($service)->id,
                    'unit_price' => 2200,
                ],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('bill_line_items', [
            'service_id' => $service->id,
            'unit_price' => 2200,
        ]);
    }

    public function test_validation_rejects_a_staff_member_not_eligible_for_the_service(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'price' => 500, 'restrict_staff' => true]);
        $ineligibleStaffProfile = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'items' => [
                [
                    'description' => $service->name,
                    'service_id' => $service->id,
                    'staff_profile_id' => $ineligibleStaffProfile->id,
                    'unit_price' => 500,
                ],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertJsonValidationErrors('items.0.staff_profile_id');
    }

    public function test_manual_line_item_without_a_service_requires_staff(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'items' => [
                ['description' => 'Retail shampoo', 'unit_price' => 350],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertJsonValidationErrors('items.0.staff_profile_id');
        $this->assertDatabaseMissing('bill_line_items', ['description' => 'Retail shampoo']);
    }

    public function test_leaving_every_client_field_blank_bills_the_walk_in_customer(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'items' => [
                ['description' => 'Retail shampoo', 'unit_price' => 350, 'staff_profile_id' => $this->anyStaffId()],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('clients', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Walk-in customer',
        ]);
    }

    public function test_typing_new_client_details_creates_a_client_and_bills_them(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_name' => 'Priya Nair',
            'client_phone' => '9876543210',
            'client_gst_number' => '32AAAAA0000A1Z5',
            'items' => [
                ['description' => 'Retail shampoo', 'unit_price' => 350, 'staff_profile_id' => $this->anyStaffId()],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('clients', [
            'tenant_id' => $this->tenant->id,
            'name' => 'Priya Nair',
            'phone' => '9876543210',
            'gst_number' => '32AAAAA0000A1Z5',
        ]);
    }

    public function test_typing_a_phone_that_matches_an_existing_client_reuses_it(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $existing = Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Priya Nair', 'phone' => '9876543210']);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_name' => 'Priya Nair',
            'client_phone' => '9876543210',
            'items' => [
                ['description' => 'Retail shampoo', 'unit_price' => 350, 'staff_profile_id' => $this->anyStaffId()],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('bills', ['client_id' => $existing->id]);
        $this->assertSame(1, Client::query()->where('phone', '9876543210')->count());
    }

    public function test_discount_percent_reduces_the_bill_total(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'discount_percent' => 10,
            'items' => [
                ['description' => 'Hair Color', 'unit_price' => 1000, 'tax_rate' => 18, 'staff_profile_id' => $this->anyStaffId()],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('bills', [
            'client_id' => $client->id,
            'discount_percent' => 10,
            'discount_amount' => 100.00,
            'total' => 900.00,
        ]);
    }

    public function test_discount_percent_above_100_is_rejected(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'discount_percent' => 150,
            'items' => [
                ['description' => 'Hair Color', 'unit_price' => 1000, 'staff_profile_id' => $this->anyStaffId()],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertJsonValidationErrors('discount_percent');
    }

    public function test_discount_amount_reduces_the_bill_total(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'discount_amount' => 84.74,
            'items' => [
                ['description' => 'Hair Color', 'unit_price' => 1000, 'tax_rate' => 18, 'staff_profile_id' => $this->anyStaffId()],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('bills', [
            'client_id' => $client->id,
            'discount_amount' => 84.74,
            'total' => 915.26,
        ]);
    }

    public function test_providing_both_discount_percent_and_discount_amount_is_rejected(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'discount_percent' => 10,
            'discount_amount' => 84.74,
            'items' => [
                ['description' => 'Hair Color', 'unit_price' => 1000, 'tax_rate' => 18, 'staff_profile_id' => $this->anyStaffId()],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertJsonValidationErrors('discount_percent');
    }

    public function test_discount_amount_exceeding_the_subtotal_is_rejected(): void
    {
        $frontDesk = User::factory()->for($this->tenant)->create();
        $frontDesk->assignRole('FrontDesk');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($frontDesk)->postJson($this->tenantUrl('/bills/settle'), [
            'client_id' => $client->id,
            'discount_amount' => 1100,
            'items' => [
                ['description' => 'Hair Color', 'unit_price' => 1000, 'tax_rate' => 18, 'staff_profile_id' => $this->anyStaffId()],
            ],
            'payment_method' => 'upi',
        ]);

        $response->assertStatus(422);
    }
}
