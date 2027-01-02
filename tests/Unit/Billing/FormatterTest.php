<?php

namespace Tests\Unit\Billing;

use App\Services\Formatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FormatterTest extends TestCase
{
    /** @return array<string, array{float|string, string}> */
    public static function amounts(): array
    {
        return [
            'zero' => [0, '₹0.00'],
            'hundreds' => ['999.5', '₹999.50'],
            'thousands' => [1178.82, '₹1,178.82'],
            'one lakh' => [187344.7, '₹1,87,344.70'],
            'one crore' => ['12345678.90', '₹1,23,45,678.90'],
            'negative' => [-187344.7, '-₹1,87,344.70'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_money_uses_indian_digit_grouping(float|string|int $value, string $expected): void
    {
        $this->assertSame($expected, Formatter::money($value));
    }

    public function test_number_without_decimals_is_grouped(): void
    {
        $this->assertSame('1,00,000', Formatter::number(100000, 0));
    }

    public function test_quantity_drops_unused_decimals(): void
    {
        $this->assertSame('4 pcs', Formatter::quantity('4.00', 'pcs'));
        $this->assertSame('2.5 ml', Formatter::quantity('2.50', 'ml'));
        $this->assertSame('10 g', Formatter::quantity(10, 'g'));
    }

    public function test_percent_is_cut_rather_than_rounded(): void
    {
        $this->assertSame('99.6%', Formatter::percent('99.60'));
        $this->assertSame('99.9%', Formatter::percent('99.96'));
        $this->assertSame('79.9%', Formatter::percent('79.90'));
        $this->assertSame('100.0%', Formatter::percent('100.00'));
    }

    public function test_dates_and_times_use_one_style(): void
    {
        $this->assertSame('28 Dec 2026', Formatter::date('2026-12-28'));
        $this->assertSame('5:00 PM', Formatter::time('17:00'));
        $this->assertSame('28 Dec 2026, 5:00 PM', Formatter::dateTime('2026-12-28 17:00:00'));
        $this->assertSame('', Formatter::date(null));
    }

    public function test_payment_methods_have_proper_names(): void
    {
        $this->assertSame('UPI', Formatter::paymentMethod('upi'));
        $this->assertSame('Bank transfer', Formatter::paymentMethod('bank_transfer'));
        $this->assertSame('Cash', Formatter::paymentMethod('cash'));
    }
}
