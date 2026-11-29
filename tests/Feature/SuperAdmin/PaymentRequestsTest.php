<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\PaymentRequest;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class PaymentRequestsTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
    }

    public function test_queue_defaults_to_pending_requests(): void
    {
        $pending = PaymentRequest::factory()->create(['utr' => 'PENDINGUTR1']);
        PaymentRequest::factory()->approved()->create(['utr' => 'APPROVEDUTR']);

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/payment-requests');

        $response->assertOk()->assertSee($pending->tenant->name)->assertViewHas('paymentRequests', fn ($page) => $page->total() === 1);
    }

    public function test_queue_can_be_filtered_by_status(): void
    {
        PaymentRequest::factory()->create();
        PaymentRequest::factory()->rejected()->count(2)->create();

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/payment-requests?status=rejected');

        $response->assertViewHas('paymentRequests', fn ($page) => $page->total() === 2);
    }

    public function test_pending_count_badge_is_shown_in_the_nav(): void
    {
        PaymentRequest::factory()->count(3)->create();

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/tenants');

        $response->assertSee('Payment requests')->assertSee('sfp-pill-amber', false);
    }

    public function test_detail_shows_the_request(): void
    {
        $request = PaymentRequest::factory()->create(['utr' => 'UTR778899']);

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin("/payment-requests/{$request->id}");

        $response->assertOk()->assertSee('UTR778899');
    }

    public function test_approving_a_pending_request_extends_validity_and_marks_it_approved(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => 'active', 'subscription_ends_at' => now()->addDays(10)]);
        $request = PaymentRequest::factory()->create(['tenant_id' => $tenant->id, 'months' => 1]);

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/approve");

        $response->assertRedirect();
        $this->assertSame('approved', $request->refresh()->status);
        $this->assertTrue($tenant->refresh()->subscription_ends_at->isAfter(now()->addDays(35)));
    }

    public function test_approving_an_already_reviewed_request_is_refused(): void
    {
        $request = PaymentRequest::factory()->approved()->create();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/approve");

        $response->assertSessionHasErrors('payment_request');
        $this->assertDatabaseCount('subscription_payments', 0);
    }

    public function test_rejecting_requires_a_reason(): void
    {
        $request = PaymentRequest::factory()->create();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/reject", ['reason' => '']);

        $response->assertSessionHasErrors('reason');
        $this->assertSame('pending', $request->refresh()->status);
    }

    public function test_rejecting_a_pending_request_stores_the_reason(): void
    {
        $request = PaymentRequest::factory()->create();

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/reject", ['reason' => 'UTR not in statement']);

        $request->refresh();
        $this->assertSame('rejected', $request->status);
        $this->assertSame('UTR not in statement', $request->reject_reason);
    }

    public function test_rejecting_an_already_approved_request_is_refused(): void
    {
        $request = PaymentRequest::factory()->approved()->create();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/reject", ['reason' => 'late']);

        $response->assertSessionHasErrors('payment_request');
        $this->assertSame('approved', $request->refresh()->status);
    }

    public function test_receipt_is_streamed_from_the_private_disk(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('receipts/r1.png', 'binary-receipt');
        $request = PaymentRequest::factory()->create(['receipt_path' => 'receipts/r1.png']);

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin("/payment-requests/{$request->id}/receipt");

        $response->assertOk();
        $this->assertSame('binary-receipt', $response->streamedContent());
    }

    public function test_missing_receipt_returns_404(): void
    {
        Storage::fake('local');
        $withoutPath = PaymentRequest::factory()->create();
        $missingFile = PaymentRequest::factory()->create(['receipt_path' => 'receipts/gone.png']);

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin("/payment-requests/{$withoutPath->id}/receipt")->assertNotFound();
        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin("/payment-requests/{$missingFile->id}/receipt")->assertNotFound();
    }

    public function test_guest_cannot_download_a_receipt(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('receipts/r1.png', 'x');
        $request = PaymentRequest::factory()->create(['receipt_path' => 'receipts/r1.png']);

        $response = $this->getFromSuperAdmin("/payment-requests/{$request->id}/receipt");

        $response->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_guest_is_redirected_to_login_for_queue_and_actions(): void
    {
        $request = PaymentRequest::factory()->create();

        $this->getFromSuperAdmin('/payment-requests')->assertRedirect($this->superAdminUrl('/login'));
        $this->postToSuperAdmin("/payment-requests/{$request->id}/approve")->assertRedirect($this->superAdminUrl('/login'));
        $this->postToSuperAdmin("/payment-requests/{$request->id}/reject", ['reason' => 'x'])->assertRedirect($this->superAdminUrl('/login'));
        $this->assertSame('pending', $request->refresh()->status);
    }
}
