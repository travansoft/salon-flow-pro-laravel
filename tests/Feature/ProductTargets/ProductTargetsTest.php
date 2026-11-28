<?php

namespace Tests\Feature\ProductTargets;

use App\Models\StaffProfile;
use App\Models\StaffTarget;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class ProductTargetsTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);

        $this->owner = User::factory()->for($this->tenant)->create();
        $this->owner->assignRole('Owner');
    }

    public function test_owner_can_set_a_product_target_without_touching_the_service_target(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAs($this->owner)->postToTenant('/incentive-targets', [
            'month' => '2026-06', 'type' => 'service', 'targets' => [$staff->id => 200000],
        ]);
        $response = $this->actingAs($this->owner)->postToTenant('/incentive-targets', [
            'month' => '2026-06', 'type' => 'product', 'targets' => [$staff->id => 15000],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('staff_targets', ['staff_profile_id' => $staff->id, 'type' => 'service', 'target_amount' => 200000]);
        $this->assertDatabaseHas('staff_targets', ['staff_profile_id' => $staff->id, 'type' => 'product', 'target_amount' => 15000]);
    }

    public function test_targets_page_shows_only_the_selected_type(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        StaffTarget::factory()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 111111]);
        StaffTarget::factory()->product()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 22222]);

        $response = $this->actingAs($this->owner)->getFromTenant('/incentive-targets?month=2026-06&type=product');

        $response->assertOk();
        $response->assertSee('22222.00');
        $response->assertDontSee('111111.00');
    }

    public function test_targets_saved_without_a_type_default_to_service(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($this->owner)->postToTenant('/incentive-targets', [
            'month' => '2026-06', 'targets' => [$staff->id => 1000],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('staff_targets', ['staff_profile_id' => $staff->id, 'type' => 'service', 'target_amount' => 1000]);
    }

    public function test_target_tracker_shows_the_product_view(): void
    {
        $response = $this->actingAs($this->owner)->getFromTenant('/reports/target-tracker?month=2026-06&type=product');

        $response->assertOk();
        $response->assertSee('Product target tracker');
    }

    public function test_stylist_cannot_save_product_targets(): void
    {
        $stylist = User::factory()->for($this->tenant)->create();
        $stylist->assignRole('Stylist');
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);

        $response = $this->actingAs($stylist)->postToTenant('/incentive-targets', [
            'month' => '2026-06', 'type' => 'product', 'targets' => [$staff->id => 1000],
        ]);

        $response->assertForbidden();
    }

    public function test_incentive_progress_page_has_a_product_view_without_slab_columns(): void
    {
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Haina Begum']);
        StaffTarget::factory()->product()->create(['tenant_id' => $this->tenant->id, 'staff_profile_id' => $staff->id, 'month' => '2026-06-01', 'target_amount' => 5000]);

        $product = $this->actingAs($this->owner)->getFromTenant('/incentive-progress?month=2026-06&type=product');
        $service = $this->actingAs($this->owner)->getFromTenant('/incentive-progress?month=2026-06');

        $product->assertOk();
        $product->assertSee('Product target progress');
        $product->assertSee('5,000.00');
        $product->assertDontSee('To next slab');
        $service->assertSee('To next slab');
    }
}
