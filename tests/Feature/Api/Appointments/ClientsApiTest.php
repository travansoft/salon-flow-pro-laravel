<?php

namespace Tests\Feature\Api\Appointments;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpApiBookings;
use Tests\TestCase;

class ClientsApiTest extends TestCase
{
    use RefreshDatabase, SetsUpApiBookings;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBookingTenant();
    }

    public function test_index_is_paginated_and_searchable_by_name_or_phone(): void
    {
        $owner = $this->apiUser('Owner');
        Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Priya Nair', 'phone' => '9000000001']);
        Client::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Rahul', 'phone' => '9111111111']);

        $this->actingAsApi($owner)->apiJson('GET', '/clients?search=priya')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Priya Nair')
            ->assertJsonPath('meta.total', 1);
        $this->actingAsApi($owner)->apiJson('GET', '/clients?search=9111')
            ->assertJsonPath('data.0.name', 'Rahul');
        $this->actingAsApi($owner)->apiJson('GET', '/clients?per_page=1')
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_owner_can_create_show_and_update_a_client(): void
    {
        $owner = $this->apiUser('Owner');

        $id = $this->actingAsApi($owner)->apiJson('POST', '/clients', ['name' => 'Meera', 'phone' => '9222222222'])
            ->assertCreated()->json('data.id');

        $this->actingAsApi($owner)->apiJson('PUT', "/clients/{$id}", ['name' => 'Meera K'])
            ->assertOk()->assertJsonPath('data.name', 'Meera K');
        $this->actingAsApi($owner)->apiJson('GET', "/clients/{$id}")
            ->assertOk()->assertJsonPath('data.phone', '9222222222')->assertJsonPath('data.visits', []);
    }

    public function test_store_validates_required_and_unique_phone(): void
    {
        $owner = $this->apiUser('Owner');
        Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '9333333333']);

        $this->actingAsApi($owner)->apiJson('POST', '/clients', [])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'phone']);
        $this->actingAsApi($owner)->apiJson('POST', '/clients', ['name' => 'Dup', 'phone' => '9333333333'])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
    }

    public function test_show_unknown_client_returns_404(): void
    {
        $owner = $this->apiUser('Owner');

        $this->actingAsApi($owner)->apiJson('GET', '/clients/999999')->assertNotFound();
    }

    public function test_quick_create_for_booking_requires_appointments_create(): void
    {
        $frontDesk = $this->apiUser('FrontDesk');
        $stylist = $this->apiUser('Stylist');

        $this->actingAsApi($stylist)->apiJson('POST', '/appointments/clients', ['name' => 'Q', 'phone' => '9444444444'])->assertForbidden();
        $this->actingAsApi($frontDesk)->apiJson('POST', '/appointments/clients', ['name' => 'Q', 'phone' => '9444444444'])
            ->assertCreated()->assertJsonPath('data.name', 'Q');
    }

    public function test_stylist_can_view_but_not_create_or_edit_clients(): void
    {
        $stylist = $this->apiUser('Stylist');
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAsApi($stylist)->apiJson('GET', '/clients')->assertOk();
        $this->actingAsApi($stylist)->apiJson('POST', '/clients', ['name' => 'X', 'phone' => '9555555555'])->assertForbidden();
        $this->actingAsApi($stylist)->apiJson('PUT', "/clients/{$client->id}", ['name' => 'X'])->assertForbidden();
    }

    public function test_guest_gets_401(): void
    {
        $this->apiJson('GET', '/clients')->assertUnauthorized();
    }
}
