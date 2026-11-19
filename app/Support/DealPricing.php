<?php

namespace App\Support;

/**
 * Calculated deal price: the package's default price plus the price of every
 * checked add-on (each add-on's custom_price is already its line total —
 * unit price × quantity, or what J4U typed).
 *
 * The deal form fills the final price with this total until J4U types a price
 * of their own (BR-02); after that the typed price is kept.
 */
final class DealPricing
{
    /**
     * Rows come from the form (and may be partial when set wholesale), so
     * every key is optional.
     *
     * @param  iterable<array<string, mixed>>  $items
     * @return array{package: int, addons: list<array{name: string, quantity: int|null, price: int|null}>, total: int}
     */
    public static function breakdown(string|int|float|null $packagePrice, iterable $items): array
    {
        $package = PaymentTermMath::rupiah($packagePrice);
        $addons = [];
        $total = $package;

        foreach ($items as $row) {
            if (empty($row['is_addon']) || empty($row['checked'])) {
                continue;
            }

            $customPrice = $row['custom_price'] ?? null;
            $price = is_numeric($customPrice) ? PaymentTermMath::rupiah($customPrice) : null;
            $total += $price ?? 0;

            $quantity = $row['quantity'] ?? 1;
            $name = $row['name'] ?? '';

            $addons[] = [
                'name' => is_string($name) ? $name : '',
                'quantity' => is_numeric($quantity) ? (int) $quantity : null,
                'price' => $price,
            ];
        }

        return ['package' => $package, 'addons' => $addons, 'total' => $total];
    }
}
