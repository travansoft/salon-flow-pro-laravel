<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class SubscriptionPlanSelectTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);
        $this->seed(PlanSeeder::class);

        $this->tenant->update([
            'plan_id' => Plan::query()->where('slug', 'growth')->value('id'),
            'subscription_status' => SubscriptionStatus::Locked,
        ]);

        $this->owner = User::factory()->for($this->tenant)->create();
        $this->owner->assignRole('Owner');
        $this->assignToBranch($this->owner);
    }

    public function test_locked_tenant_sees_every_active_plan_with_select_buttons_and_how_to_pay(): void
    {
        $response = $this->actingAs($this->owner)->getFromTenant('/subscription');

        $response->assertOk()
            ->assertSee('Choose plan')
            ->assertSee('?plan=starter', false)
            ->assertSee('?plan=pro', false)
            ->assertSee('Enter the UTR and upload your receipt');
    }

    public function test_selecting_a_plan_shows_its_amount_and_prefills_the_form(): void
    {
        $starter = Plan::query()->where('slug', 'starter')->firstOrFail();

        $response = $this->actingAs($this->owner)->getFromTenant('/subscription?plan=starter');

        $response->assertOk()
            ->assertSee('Amount due for Starter')
            ->assertSee('name="plan_id" value="'.$starter->id.'"', false)
            ->assertSee('value="'.number_format((float) $starter->price_monthly, 2, '.', '').'"', false);
    }

    public function test_custom_price_is_used_for_the_selected_plan(): void
    {
        $this->tenant->update(['custom_price' => 400]);

        $response = $this->actingAs($this->owner)->getFromTenant('/subscription?plan=pro');

        $response->assertSee('400.00')->assertSee('1,200.00');
    }

    public function test_unknown_plan_query_falls_back_to_the_current_plan(): void
    {
        $response = $this->actingAs($this->owner)->getFromTenant('/subscription?plan=ghost');

        $response->assertOk()->assertDontSee('name="plan_id"', false);
    }

    public function test_payment_request_stores_the_selected_plan(): void
    {
        $pro = Plan::query()->where('slug', 'pro')->firstOrFail();

        $this->actingAs($this->owner)->postToTenant('/subscription/payment-requests', [
            'amount' => 1999,
            'paid_on' => now()->toDateString(),
            'mode' => 'upi',
            'utr' => 'UTR1234567890',
            'months' => 1,
            'plan_id' => $pro->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('payment_requests', ['tenant_id' => $this->tenant->id, 'plan_id' => $pro->id]);
    }

    public function test_payment_request_rejects_an_inactive_plan(): void
    {
        $plan = Plan::query()->where('slug', 'starter')->firstOrFail();
        $plan->update(['is_active' => false]);

        $response = $this->actingAs($this->owner)->postToTenant('/subscription/payment-requests', [
            'amount' => 499,
            'paid_on' => now()->toDateString(),
            'mode' => 'upi',
            'utr' => 'UTR1234567891',
            'months' => 1,
            'plan_id' => $plan->id,
        ]);

        $response->assertSessionHasErrors('plan_id');
        $this->assertSame(0, PaymentRequest::query()->count());
    }

    public function test_manager_without_manage_permission_gets_no_select_buttons(): void
    {
        $viewer = User::factory()->for($this->tenant)->create();
        $viewer->assignRole('Manager');
        $this->assignToBranch($viewer);

        $response = $this->actingAs($viewer)->getFromTenant('/subscription');

        if ($response->status() === 403) {
            $response->assertForbidden();

            return;
        }

        $response->assertDontSee('?plan=starter', false);
    }
}
