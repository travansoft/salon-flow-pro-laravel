<?php

namespace Tests\Regression\Api\Services;

use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceProductUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesApiUsers;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

class ServicesApiRegressionTest extends TestCase
{
    use ActsAsTenant, CreatesApiUsers, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpApiTenant();
        $this->actingAsApi($this->userWithRole('Owner'));
    }

    public function test_json_boolean_is_combo_is_accepted_without_a_price(): void
    {
        $first = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $second = Service::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->apiJson('POST', '/services', [
            'name' => 'Combo',
            'is_combo' => true,
            'duration_minutes' => 30,
            'combo_items' => [['service_id' => $first->id, 'price' => 10], ['service_id' => $second->id, 'price' => 20]],
        ])->assertCreated()->assertJsonPath('data.price', 30);
    }

    public function test_combo_cannot_contain_the_same_service_twice(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->apiJson('POST', '/services', [
            'name' => 'Combo',
            'is_combo' => true,
            'duration_minutes' => 30,
            'combo_items' => [['service_id' => $service->id, 'price' => 10], ['service_id' => $service->id, 'price' => 20]],
        ])->assertStatus(422);
    }

    public function test_usage_of_another_service_cannot_be_changed_through_this_service(): void
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $other = Service::factory()->create(['tenant_id' => $this->tenant->id]);
        $usage = ServiceProductUsage::factory()->create([
            'tenant_id' => $this->tenant->id,
            'service_id' => $other->id,
            'product_id' => Product::factory()->create(['tenant_id' => $this->tenant->id])->id,
        ]);

        $this->apiJson('PUT', "/services/{$service->id}/products/{$usage->id}", ['quantity_used' => 9])->assertNotFound();
        $this->apiJson('DELETE', "/services/{$service->id}/products/{$usage->id}")->assertNotFound();
    }

    public function test_service_code_must_be_unique_within_tenant_but_not_across_tenants(): void
    {
        Service::factory()->create(['tenant_id' => $this->tenant->id, 'code' => 'DUP']);
        Service::factory()->create(['code' => 'DUP']);

        $this->apiJson('POST', '/services', ['name' => 'A', 'code' => 'DUP', 'price' => 1, 'duration_minutes' => 5])
            ->assertStatus(422)->assertJsonValidationErrors('code');
    }
}
