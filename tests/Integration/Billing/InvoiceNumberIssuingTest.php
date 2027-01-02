<?php

namespace Tests\Integration\Billing;

use App\Models\Bill;
use App\Models\Branch;
use App\Models\Client;
use App\Models\User;
use App\Repositories\Contracts\BillRepositoryInterface;
use App\Services\BillingService;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class InvoiceNumberIssuingTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        app(TenantContext::class)->set($this->tenant);
        $this->branch = Branch::defaultForTenant($this->tenant->id);
        app(BranchContext::class)->set($this->branch);
    }

    public function test_switching_format_keeps_issued_numbers_and_continues_the_count(): void
    {
        $first = $this->bill();
        $this->tenant->update(['short_invoice_number' => true]);
        $second = $this->bill();

        $this->assertSame('INV/2026-27/00001', $first->fresh()->invoiceNumber());
        $this->assertSame('INV/26-27/00002', $second->invoiceNumber());
    }

    public function test_renaming_the_prefix_does_not_rename_an_issued_bill(): void
    {
        $bill = $this->bill();

        $this->branch->update(['invoice_prefix' => 'NEW']);

        $this->assertSame('INV/2026-27/00001', $bill->fresh()->invoiceNumber());
    }

    public function test_bills_are_found_by_either_format(): void
    {
        $this->tenant->update(['short_invoice_number' => true]);
        $bill = $this->bill();
        $repository = app(BillRepositoryInterface::class);

        $this->assertTrue($repository->findByInvoiceNumber('inv/26-27/00001')->is($bill));
        $this->assertTrue($repository->findByInvoiceNumber('INV/2026-27/00001')->is($bill));
    }

    private function bill(): Bill
    {
        return app(BillingService::class)->createManualBill(
            Client::factory()->create(['tenant_id' => $this->tenant->id])->id,
            User::factory()->for($this->tenant)->create()->id,
            [['description' => 'Item', 'unit_price' => 100]],
            billDate: Carbon::parse('2026-06-01'),
        );
    }
}
