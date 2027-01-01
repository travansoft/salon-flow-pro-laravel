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
        $lines[] = $this->pair('Date', $bill->created_at->format(Formatter::DateTimeFormat));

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
            $lines[] = $this->pair("   {$item->quantity} x ".Formatter::number((float) $item->unit_price), Formatter::number((float) $item->line_total));
        }

        $lines[] = $this->rule();
        $lines[] = $this->pair('Item Qty', (string) $bill->lineItems->sum('quantity'));

        if ((float) $bill->discount_amount > 0) {
            $lines[] = $this->pair('Discount ('.Formatter::number((float) $bill->discount_percent).'%)', '-'.Formatter::number((float) $bill->discount_amount));
        }

        $lines[] = $this->pair('Taxable Amt', Formatter::number((float) bcsub((string) $bill->subtotal, (string) $bill->discount_amount, 2)));

        foreach ($bill->gstBreakdownByRate() as $rate => $amounts) {
            if (bccomp($amounts['taxable'], '0', 2) <= 0) {
                continue;
            }

            $lines[] = $this->pair("GST {$rate}% on ".Formatter::number((float) $amounts['taxable']), '');

            foreach (['cgst' => 'CGST', 'sgst' => 'SGST', 'igst' => 'IGST'] as $key => $label) {
                if (bccomp($amounts[$key], '0', 2) > 0) {
                    $lines[] = $this->pair("  {$label}", Formatter::number((float) $amounts[$key]));
                }
            }
        }

        $lines[] = $this->rule();
        $lines[] = $this->pair('BILL AMOUNT', 'Rs. '.Formatter::number((float) $bill->total));
        $lines[] = NumberToWords::rupees((float) $bill->total);
        $lines[] = $this->rule();

        foreach ($bill->payments as $payment) {
            $method = Formatter::paymentMethod($payment->method);
            $lines[] = $this->pair("Paid ({$method})", Formatter::number((float) $payment->amount));
        }

        $lines[] = $this->pair('Balance due', Formatter::number((float) $bill->balanceDue()));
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
