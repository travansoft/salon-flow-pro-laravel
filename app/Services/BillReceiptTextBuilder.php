<?php

namespace App\Services;

use App\Models\Bill;

class BillReceiptTextBuilder
{
    private const Width = 32;

    public function build(Bill $bill): string
    {
        $bill->loadMissing(['lineItems', 'client', 'tenant', 'createdBy', 'branch', 'payments']);

        $tenant = $bill->tenant;
        $lines = [];

        $lines[] = $this->center($tenant->legal_name ?? $tenant->name);

        if ($tenant->address) {
            $lines[] = $this->center($tenant->address);
        }

        if ($tenant->phone) {
            $lines[] = $this->center("PH: {$tenant->phone}");
        }

        if ($tenant->gst_number) {
            $lines[] = $this->center("GSTIN: {$tenant->gst_number}");
        }

        $lines[] = $this->rule();
        $lines[] = $this->center('INVOICE');
        $lines[] = $this->rule();
        $lines[] = $this->pair('Inv. No.', $bill->invoiceNumber());
        $lines[] = $this->pair('Date', $bill->created_at->format('d-M-Y h:i A'));

        if ($bill->createdBy) {
            $lines[] = $this->pair('Billed by', $bill->createdBy->name);
        }

        $lines[] = $this->pair('Customer', $bill->client->name);

        if ($bill->client->gst_number) {
            $lines[] = $this->pair('Customer GSTIN', $bill->client->gst_number);
        }

        $lines[] = $this->rule();

        foreach ($bill->lineItems as $index => $item) {
            $number = $index + 1;
            $lines[] = "{$number}. {$item->description}";
            $lines[] = $this->pair("   {$item->quantity} x ".number_format((float) $item->unit_price, 2), number_format((float) $item->line_total, 2));
        }

        $lines[] = $this->rule();
        $lines[] = $this->pair('Item Qty', (string) $bill->lineItems->sum('quantity'));

        if ((float) $bill->discount_amount > 0) {
            $lines[] = $this->pair('Discount ('.number_format((float) $bill->discount_percent, 2).'%)', '-'.number_format((float) $bill->discount_amount, 2));
        }

        $lines[] = $this->pair('Taxable Amt', number_format((float) bcsub((string) $bill->subtotal, (string) $bill->discount_amount, 2), 2));

        foreach ($bill->gstBreakdownByRate() as $rate => $amounts) {
            if (bccomp($amounts['taxable'], '0', 2) <= 0) {
                continue;
            }

            $lines[] = $this->pair("GST {$rate}% on ".number_format((float) $amounts['taxable'], 2), '');

            foreach (['cgst' => 'CGST', 'sgst' => 'SGST', 'igst' => 'IGST'] as $key => $label) {
                if (bccomp($amounts[$key], '0', 2) > 0) {
                    $lines[] = $this->pair("  {$label}", number_format((float) $amounts[$key], 2));
                }
            }
        }

        $lines[] = $this->rule();
        $lines[] = $this->pair('BILL AMOUNT', 'Rs. '.number_format((float) $bill->total, 2));
        $lines[] = NumberToWords::rupees((float) $bill->total);
        $lines[] = $this->rule();

        foreach ($bill->payments as $payment) {
            $method = strtoupper($payment->method);
            $lines[] = $this->pair("Paid ({$method})", number_format((float) $payment->amount, 2));
        }

        $lines[] = $this->pair('Balance due', number_format((float) $bill->balanceDue(), 2));
        $lines[] = $this->rule();
        $lines[] = $this->center('Thank you, Visit again..');

        return implode("\n", $lines);
    }

    private function rule(): string
    {
        return str_repeat('-', self::Width);
    }

    private function center(string $text): string
    {
        $padding = max(0, intdiv(self::Width - mb_strlen($text), 2));

        return str_repeat(' ', $padding).$text;
    }

    private function pair(string $label, string $value): string
    {
        $gap = max(1, self::Width - mb_strlen($label) - mb_strlen($value));

        return $label.str_repeat(' ', $gap).$value;
    }
}
