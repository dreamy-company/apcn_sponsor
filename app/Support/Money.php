<?php

namespace App\Support;

use App\Enums\Currency;

/**
 * Money display. Currencies are never mixed or converted: totals across
 * deals are kept per currency and shown side by side.
 */
final class Money
{
    /** "Rp 1.000.000" / "USD 12,500.00". */
    public static function format(string|int|float|null $amount, Currency|string|null $currency = null): string
    {
        return Currency::fromValue($currency)->format($amount);
    }

    /**
     * Sum amounts per currency.
     *
     * @param  iterable<mixed>  $rows
     * @param  callable(mixed): (string|int|float|null)  $amount
     * @param  callable(mixed): (Currency|string|null)  $currency
     * @return array<string, float> currency code => total (IDR first)
     */
    public static function totals(iterable $rows, callable $amount, callable $currency): array
    {
        $totals = [];

        foreach ($rows as $row) {
            $code = Currency::fromValue($currency($row))->value;
            $value = $amount($row);
            $totals[$code] = ($totals[$code] ?? 0.0) + (is_numeric($value) ? (float) $value : 0.0);
        }

        uksort($totals, fn (string $a, string $b): int => array_search($a, array_column(Currency::cases(), 'value'), true)
            <=> array_search($b, array_column(Currency::cases(), 'value'), true));

        return $totals;
    }

    /**
     * "Rp 1.000.000 · USD 12,500.00"; "Rp 0" when empty.
     *
     * @param  array<string, float|int|string>  $totals
     */
    public static function formatTotals(array $totals, string $separator = ' · '): string
    {
        if ($totals === []) {
            return Currency::IDR->format(0);
        }

        $parts = [];

        foreach ($totals as $code => $total) {
            $parts[] = Currency::fromValue((string) $code)->format($total);
        }

        return implode($separator, $parts);
    }
}
