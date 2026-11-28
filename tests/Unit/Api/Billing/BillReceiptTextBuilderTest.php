<?php

namespace Tests\Unit\Api\Billing;

use App\Models\Bill;
use App\Models\BillLineItem;
use App\Models\BillPayment;
use App\Models\Branch;
use App\Models\Client;
use App\Models\Tenant;
use App\Services\BillReceiptTextBuilder;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BillReceiptTextBuilderTest extends TestCase
{
    private function bill(): Bill
    {
        $bill = new Bill([
            'bill_number' => 7, 'subtotal' => '1000.00', 'discount_amount' => '100.00', 'discount_percent' => '10',
            'tax_amount' => '162.00', 'cgst_amount' => '81.00', 'sgst_amount' => '81.00', 'igst_amount' => '0.00',
            'total' => '1062.00', 'amount_paid' => '500.00',
        ]);
        $bill->created_at = Carbon::parse('2026-11-28 10:30:00');

        $item = new BillLineItem([
            'description' => 'Haircut', 'quantity' => 2, 'unit_price' => '500.00', 'tax_rate' => '18',
            'line_total' => '1000.00', 'discount_amount' => '100.00', 'cgst_amount' => '81.00', 'sgst_amount' => '81.00', 'igst_amount' => '0.00',
        ]);

        $bill->setRelation('lineItems', collect([$item]));
        $bill->setRelation('client', new Client(['name' => 'Asha']));
        $bill->setRelation('tenant', new Tenant(['name' => 'Mejora Salon', 'phone' => '9999999999']));
        $bill->setRelation('branch', new Branch);
        $bill->setRelation('createdBy', null);
        $bill->setRelation('payments', collect([new BillPayment(['method' => 'cash', 'amount' => '500.00'])]));

        return $bill;
    }

    public function test_receipt_contains_header_items_totals_and_payments(): void
    {
        $text = (new BillReceiptTextBuilder)->build($this->bill());

        $this->assertStringContainsString('Mejora Salon', $text);
        $this->assertStringContainsString('1. Haircut', $text);
        $this->assertStringContainsString('2 x 500.00', $text);
        $this->assertStringContainsString('Discount (10.00%)', $text);
        $this->assertStringContainsString('CGST', $text);
        $this->assertStringContainsString('Rs. 1,062.00', $text);
        $this->assertStringContainsString('Paid (CASH)', $text);
        $this->assertStringContainsString('562.00', $text);
    }

    public function test_receipt_lines_never_exceed_the_thermal_width_for_pairs(): void
    {
        $text = (new BillReceiptTextBuilder)->build($this->bill());

        foreach (explode("\n", $text) as $line) {
            $this->assertLessThanOrEqual(40, mb_strlen($line));
        }
    }
}
