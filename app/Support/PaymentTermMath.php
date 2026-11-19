<?php

namespace App\Support;

/**
 * Arithmetic behind the payment-term helpers in the deal form.
 *
 * Only amounts are stored (payment_terms.amount); a percentage is an input
 * aid, converted to whole rupiah here. Terms still need not add up to the
 * final price (BR-03) — these helpers only make it easy when they should.
 */
final class PaymentTermMath
{
    /** Whole rupiah from a stored or typed amount ("1250000000.00", "", null → 0). */
    public static function rupiah(string|int|float|null $value): int
    {
        return is_numeric($value) ? (int) round((float) $value) : 0;
    }

    /** $percent of $finalPrice, rounded to whole rupiah. */
    public static function amountFromPercent(string|int|float|null $finalPrice, string|int|float|null $percent): int
    {
        if (! is_numeric($percent)) {
            return 0;
        }

        return (int) round(self::rupiah($finalPrice) * (float) $percent / 100);
    }

    /** Share of the final price, rounded to 2 decimals; null when there is no final price. */
    public static function percentOf(string|int|float|null $amount, string|int|float|null $finalPrice): ?float
    {
        $total = self::rupiah($finalPrice);

        return $total > 0 ? round(self::rupiah($amount) / $total * 100, 2) : null;
    }

    /** "30", "33.33", "12.5" — a percentage for an input or a label. */
    public static function formatPercent(?float $percent): string
    {
        if ($percent === null) {
            return '';
        }

        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.');
    }

    /**
     * Split the final price into $count whole-rupiah amounts that add up
     * exactly; the last term absorbs the rounding.
     *
     * @return list<int>
     */
    public static function splitEvenly(string|int|float|null $finalPrice, int $count): array
    {
        if ($count < 1) {
            return [];
        }

        $total = self::rupiah($finalPrice);
        $share = intdiv($total, $count);
        $amounts = [];

        for ($i = 1; $i < $count; $i++) {
            $amounts[] = $share;
        }

        $amounts[] = $total - $share * ($count - 1);

        return $amounts;
    }

    /**
     * Totals for the payment-term summary.
     *
     * @param  iterable<array{amount?: string|int|float|null}>  $terms
     * @return array{final: int, total: int, remaining: int, percent: float|null}
     */
    public static function summary(string|int|float|null $finalPrice, iterable $terms): array
    {
        $total = 0;

        foreach ($terms as $term) {
            $total += self::rupiah($term['amount'] ?? null);
        }

        $final = self::rupiah($finalPrice);

        return [
            'final' => $final,
            'total' => $total,
            'remaining' => $final - $total,
            'percent' => self::percentOf($total, $final),
        ];
    }
}
