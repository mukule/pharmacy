<?php

namespace App\Libraries;

/**
 * All money arithmetic is done in integer cents; DB stores DECIMAL(12,2).
 */
final class Money
{
    public static function toCents(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return (int) round(((float) str_replace(',', '', (string) $value)) * 100);
    }

    /** Cents -> "1234.50" (DB / form format). */
    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $abs  = abs($cents);

        return sprintf('%s%d.%02d', $sign, intdiv($abs, 100), $abs % 100);
    }

    /** Display format: "KES 1,234.50". */
    public static function format(string|int|float|null $amount, bool $withCurrency = true): string
    {
        $s = number_format(self::toCents($amount) / 100, 2);

        return $withCurrency ? 'KES ' . $s : $s;
    }
}
