<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class SubscriptionPageTest extends TestCase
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
            'subscription_status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->addDays(5),
        ]);

        $this->owner = $this->userWithRole('Owner');
    }

    private function userWithRole(string $role, ?Tenant $tenant = null): User
    {
        $user = User::factory()->for($tenant ?? $this->tenant)->create();
        $user->assignRole($role);

        if ($tenant === null) {
            $this->assignToBranch($user);
        }

        return $user;
    }

    /** @return array<string, mixed> */
    private function paymentPayload(array $overrides = []): array
    {
        return array_merge([
            'plan_id' => $this->tenant->plan_id,
            'period' => 'monthly',
            'paid_on' => now()->toDateString(),
            'mode' => 'neft',
            'utr' => 'NEFT0000123456',
        ], $overrides);
    }

    public function test_owner_sees_plan_validity_amount_due_and_gst_total(): void
    {
        $response = $this->actingAs($this->owner)->getFromTenant('/subscription');

        $response->assertOk()
            ->assertSee('Growth')
            ->assertSee('Free trial')
            ->assertSee('5 days')
            ->assertSee('999.00')
            ->assertSee('179.82')
            ->assertSee('1,178.82')
            ->assertSee('18% GST');
    }

    public function test_custom_price_overrides_plan_price_in_amount_due(): void
    {
        $this->tenant->update(['custom_price' => 750]);

        $response = $this->actingAs($this->owner)->getFromTenant('/subscription');

        $response->assertSee('750.00')->assertSee('135.00')->assertSee('885.00');
    }

    public function test_amount_paid_is_not_an_editable_field(): void
    {
        $response = $this->actingAs($this->owner)->getFromTenant('/subscription');

        $response->assertDontSee('name="amount"', false)->assertDontSee('name="months"', false);
    }

    public function test_submitted_amount_and_months_are_ignored_and_computed_with_gst(): void
    {
        $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload([
            'amount' => 1,
            'months' => 12,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_requests', ['tenant_id' => $this->tenant->id, 'amount' => 1178.82, 'months' => 1]);
    }

    public function test_only_enabled_payment_instructions_are_shown(): void
    {
        PlatformSetting::query()->updateOrCreate(['key' => 'payment_upi_enabled'], ['value' => '1']);
        PlatformSetting::query()->updateOrCreate(['key' => 'payment_upi_id'], ['value' => 'travasalon@upi']);
        PlatformSetting::query()->updateOrCreate(['key' => 'payment_bank_enabled'], ['value' => '0']);
        PlatformSetting::query()->updateOrCreate(['key' => 'payment_bank_ifsc'], ['value' => 'HDFC0001234']);
        PlatformSetting::query()->updateOrCreate(['key' => 'payment_note'], ['value' => 'Add your Salon ID in the remark']);

        $response = $this->actingAs($this->owner)->getFromTenant('/subscription');

        $response->assertSee('travasalon@upi')
            ->assertSee('Add your Salon ID in the remark')
            ->assertDontSee('HDFC0001234');
    }

    public function test_trial_banner_shows_in_layout_when_seven_days_or_fewer_remain(): void
    {
        $this->actingAs($this->owner)->getFromTenant('/dashboard')->assertSee('Free trial: 5 days left');
    }

    public function test_no_banner_when_trial_has_plenty_of_time(): void
    {
        $this->tenant->update(['trial_ends_at' => now()->addDays(12)]);

        $this->actingAs($this->owner)->getFromTenant('/dashboard')->assertDontSee('days left.');
    }

    public function test_owner_can_submit_payment_request_with_receipt(): void
    {
        $response = $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload([
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ]));

        $response->assertRedirect($this->tenantUrl('/subscription'));
        $paymentRequest = PaymentRequest::query()->where('tenant_id', $this->tenant->id)->firstOrFail();
        $this->assertSame('pending', $paymentRequest->status);
        $this->assertSame($this->owner->id, $paymentRequest->submitted_by);
        $this->assertSame($this->tenant->plan_id, $paymentRequest->plan_id);
        Storage::disk('local')->assertExists($paymentRequest->receipt_path);
        Storage::disk('public')->assertMissing($paymentRequest->receipt_path);
    }

    public function test_payment_request_without_receipt_is_accepted(): void
    {
        $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_requests', ['tenant_id' => $this->tenant->id, 'receipt_path' => null]);
    }

    public function test_payment_request_validation(): void
    {
        $response = $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), [
            'period' => 'weekly',
            'paid_on' => now()->addDay()->toDateString(),
            'mode' => 'cheque',
            'utr' => '1',
            'receipt' => UploadedFile::fake()->create('virus.exe', 10),
        ]);

        $response->assertSessionHasErrors(['plan_id', 'period', 'paid_on', 'mode', 'utr', 'receipt']);
        $this->assertDatabaseCount('payment_requests', 0);
    }

    public function test_receipt_larger_than_four_megabytes_is_rejected(): void
    {
        $response = $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload([
            'receipt' => UploadedFile::fake()->create('big.pdf', 5000, 'application/pdf'),
        ]));

        $response->assertSessionHasErrors('receipt');
    }

    public function test_duplicate_pending_utr_is_rejected(): void
    {
        $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload());

        $response = $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload());

        $response->assertSessionHasErrors('utr');
        $this->assertDatabaseCount('payment_requests', 1);
    }

    public function test_payment_request_submission_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload(['utr' => "REF-{$attempt}-000000"]));
        }

        $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload(['utr' => 'REF-6-000000']))
            ->assertStatus(429);
    }

    public function test_receipt_is_downloadable_by_the_owning_tenant(): void
    {
        $this->actingAs($this->owner)->post($this->tenantUrl('/subscription/payment-requests'), $this->paymentPayload([
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ]));
        $paymentRequest = PaymentRequest::query()->firstOrFail();

        $this->actingAs($this->owner)->getFromTenant("/subscription/payment-requests/{$paymentRequest->id}/receipt")->assertOk();
    }

    public function test_receipt_of_another_tenant_returns_not_found(): void
    {
        $otherTenant = Tenant::factory()->create();
        $foreign = PaymentRequest::factory()->create(['tenant_id' => $otherTenant->id, 'receipt_path' => 'payment-receipts/other/file.png']);
        Storage::disk('local')->put('payment-receipts/other/file.png', 'secret');

        $this->actingAs($this->owner)->getFromTenant("/subscription/payment-requests/{$foreign->id}/receipt")->assertNotFound();
    }

    public function test_rejected_request_shows_reason_to_the_salon(): void
    {
        PaymentRequest::factory()->create([
            'tenant_id' => $this->tenant->id,
            'status' => 'rejected',
            'reject_reason' => 'UTR not found in bank statement',
        ]);

        $this->actingAs($this->owner)->getFromTenant('/subscription')->assertSee('UTR not found in bank statement');
    }

    public function test_manager_cannot_view_or_submit_subscription(): void
    {
        $manager = $this->userWithRole('Manager');

        $this->actingAs($manager)->getFromTenant('/subscription')->assertForbidden();
        $this->actingAs($manager)->postToTenant('/subscription/payment-requests', $this->paymentPayload())->assertForbidden();
    }

    public function test_viewer_role_with_view_only_can_see_but_not_submit(): void
    {
        $viewer = User::factory()->for($this->tenant)->create();
        $viewer->givePermissionTo('subscription.view');
        $this->assignToBranch($viewer);

        $this->actingAs($viewer)->getFromTenant('/subscription')->assertOk()->assertDontSee('I have paid');
        $this->actingAs($viewer)->postToTenant('/subscription/payment-requests', $this->paymentPayload())->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->getFromTenant('/subscription')->assertRedirect();
        $this->assertGuest();
    }
}
