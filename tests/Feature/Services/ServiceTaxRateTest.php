<?php

namespace Tests\Feature\Services;

use App\Models\Service;
use App\Models\ServiceTaxRate;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class ServiceTaxRateTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    private User $owner;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
        $this->owner = $this->userWithRole('Owner');
        $this->service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_owner_can_add_a_dated_rate_and_see_it_on_the_item(): void
    {
        $this->actingAs($this->owner)->getFromTenant("/services/{$this->service->id}/tax-rates/create")->assertOk();

        $this->actingAs($this->owner)->postJson($this->tenantUrl("/services/{$this->service->id}/tax-rates"), [
            'tax_rate' => 5,
            'effective_from' => '2027-04-01',
        ])->assertRedirect();

        $this->assertDatabaseHas('service_tax_rates', [
            'service_id' => $this->service->id,
            'tenant_id' => $this->tenant->id,
            'tax_rate' => 5,
            'created_by' => $this->owner->id,
        ]);
        $this->actingAs($this->owner)->getFromTenant("/services/{$this->service->id}")->assertOk()->assertSee('01 Apr 2027');
    }

    public function test_rate_and_start_date_are_required(): void
    {
        $this->actingAs($this->owner)->postJson($this->tenantUrl("/services/{$this->service->id}/tax-rates"), [
            'tax_rate' => 101,
        ])->assertUnprocessable()->assertJsonValidationErrors(['tax_rate', 'effective_from']);
    }

    public function test_removing_a_rate_soft_deletes_it(): void
    {
        $rate = ServiceTaxRate::factory()->create(['service_id' => $this->service->id]);

        $this->actingAs($this->owner)->deleteFromTenant("/services/{$this->service->id}/tax-rates/{$rate->id}")->assertRedirect();

        $this->assertSoftDeleted('service_tax_rates', ['id' => $rate->id]);
    }

    public function test_a_rate_of_another_item_is_not_found(): void
    {
        $other = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $rate = ServiceTaxRate::factory()->create(['service_id' => $other->id]);

        $this->actingAs($this->owner)->deleteFromTenant("/services/{$this->service->id}/tax-rates/{$rate->id}")->assertNotFound();
    }

    public function test_stylist_cannot_manage_rates(): void
    {
        $stylist = $this->userWithRole('Stylist');
        $rate = ServiceTaxRate::factory()->create(['service_id' => $this->service->id]);

        $this->actingAs($stylist)->getFromTenant("/services/{$this->service->id}/tax-rates/create")->assertForbidden();
        $this->actingAs($stylist)->postJson($this->tenantUrl("/services/{$this->service->id}/tax-rates"), ['tax_rate' => 5, 'effective_from' => '2027-04-01'])->assertForbidden();
        $this->actingAs($stylist)->deleteFromTenant("/services/{$this->service->id}/tax-rates/{$rate->id}")->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->getFromTenant("/services/{$this->service->id}/tax-rates/create")->assertRedirect($this->tenantUrl('/login'));
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);

        return $user;
    }
}
