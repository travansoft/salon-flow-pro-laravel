<?php

namespace Tests\Unit\Billing;

use App\Services\InvoiceNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvoiceNumberTest extends TestCase
{
    public function test_long_format_is_unchanged(): void
    {
        $this->assertSame('INV/2026-27/00325', InvoiceNumber::format('INV', '2026-27', 325, short: false));
    }

    public function test_short_format_drops_the_century(): void
    {
        $this->assertSame('INV/26-27/00325', InvoiceNumber::format('INV', '2026-27', 325, short: true));
    }

    /** @return array<string, array{string, int}> */
    public static function growingNumbers(): array
    {
        return [
            'first bill' => ['INV', 1],
            'five digits' => ['INV', 99999],
            'six digits' => ['INV', 999999],
            'longest prefix' => ['ABCD', 99999],
        ];
    }

    #[DataProvider('growingNumbers')]
    public function test_short_format_stays_within_the_gst_limit(string $prefix, int $number): void
    {
        $this->assertLessThanOrEqual(InvoiceNumber::MaxLength, strlen(InvoiceNumber::format($prefix, '2026-27', $number, short: true)));
    }
}
