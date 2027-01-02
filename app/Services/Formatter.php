<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The single place that turns values into text for pages, print, PDF and
 * messages. Registered as the "Format" alias for Blade.
 */
class Formatter
{
    public const DateFormat = 'd M Y';

    public const TimeFormat = 'g:i A';

    public const DateTimeFormat = 'd M Y, g:i A';

    /** @var array<string, string> */
    private const PaymentMethods = [
        'upi' => 'UPI',
        'cash' => 'Cash',
        'card' => 'Card',
        'bank_transfer' => 'Bank transfer',
    ];

    /** Indian digit grouping: the last three digits, then pairs (1,87,344.70). */
    public static function number(int|float|string|null $value, int $decimals = 2): string
    {
        $plain = number_format((float) $value, $decimals, '.', '');
        $sign = str_starts_with($plain, '-') ? '-' : '';
        [$whole, $fraction] = array_pad(explode('.', ltrim($plain, '-'), 2), 2, null);

        if (strlen($whole) > 3) {
            $head = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($whole, 0, -3));
            $whole = $head.','.substr($whole, -3);
        }

        return $sign.$whole.($fraction === null ? '' : ".{$fraction}");
    }

    public static function money(int|float|string|null $value, int $decimals = 2): string
    {
        $number = self::number($value, $decimals);

        if (str_starts_with($number, '-')) {
            return '-₹'.substr($number, 1);
        }

        return "₹{$number}";
    }

    /** Drops trailing zeros, so 4.00 reads "4" while 2.50 keeps "2.5". */
    public static function quantity(int|float|string|null $value, ?string $unit = null): string
    {
        $number = self::number($value);

        if (str_contains($number, '.')) {
            $number = rtrim(rtrim($number, '0'), '.');
        }

        return trim("{$number} {$unit}");
    }

    /**
     * Cuts, never rounds, so 99.96 reads "99.9%" and is not mistaken for a
     * slab that was not reached.
     */
    public static function percent(int|float|string|null $value, int $decimals = 1): string
    {
        $factor = 10 ** $decimals;
        $cut = floor(round((float) $value * $factor, 6)) / $factor;

        return number_format($cut, $decimals, '.', '').'%';
    }

    public static function date(CarbonInterface|string|null $value): string
    {
        return self::moment($value, self::DateFormat);
    }

    public static function time(CarbonInterface|string|null $value): string
    {
        return self::moment($value, self::TimeFormat);
    }

    public static function dateTime(CarbonInterface|string|null $value): string
    {
        return self::moment($value, self::DateTimeFormat);
    }

    public static function paymentMethod(?string $method): string
    {
        if ($method === null || $method === '') {
            return '';
        }

        return self::PaymentMethods[$method] ?? ucfirst(str_replace('_', ' ', $method));
    }

    private static function moment(CarbonInterface|string|null $value, string $format): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return ($value instanceof CarbonInterface ? $value : Carbon::parse($value))->format($format);
    }
}
