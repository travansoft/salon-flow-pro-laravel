<?php

namespace App\Services;

class InvoiceNumber
{
    /** The GST limit on the length of an invoice number. */
    public const MaxLength = 16;

    public const ShortPrefixLength = 4;

    private const Digits = 5;

    /**
     * The long form is INV/2026-27/00001, the short form INV/26-27/00001. The
     * short form gives up zero padding before it would pass the GST limit.
     */
    public static function format(string $prefix, string $financialYear, int $billNumber, bool $short): string
    {
        $digits = self::Digits;

        if ($short) {
            $financialYear = substr($financialYear, 2);
            $digits = max(1, min($digits, self::MaxLength - strlen("{$prefix}/{$financialYear}/")));
        }

        return "{$prefix}/{$financialYear}/".str_pad((string) $billNumber, $digits, '0', STR_PAD_LEFT);
    }
}
