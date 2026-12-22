<?php

namespace Tests\Regression\Clients;

use App\Models\Client;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class DuplicatePhoneNoLongerCreatesTwoClientsFixTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    public function test_same_number_in_a_different_format_no_longer_creates_a_second_client(): void
    {
        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole('FrontDesk');
        Client::factory()->create(['tenant_id' => $this->tenant->id, 'phone' => '9000000001']);

        $response = $this->actingAs($user)->postToTenant('/clients', ['name' => 'Again', 'phone' => '+91 90000 00001']);

        $response->assertSessionHasErrors('phone');
        $this->assertSame(1, Client::query()->where('tenant_id', $this->tenant->id)->count());
    }
}
