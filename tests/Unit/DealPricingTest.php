<?php

namespace Tests\Unit;

use App\Support\DealPricing;
use PHPUnit\Framework\TestCase;

class DealPricingTest extends TestCase
{
    public function test_total_is_the_package_price_plus_checked_add_ons(): void
    {
        $items = [
            $this->row('Base Booth', addon: false, checked: true, price: ''),
            $this->row('Gala Dinner', addon: true, checked: true, price: '1176500000.00'),
            $this->row('Shuttle Bus', addon: true, checked: true, price: '181000000', quantity: 2),
            $this->row('Unchecked', addon: true, checked: false, price: '999999'),
        ];

        $breakdown = DealPricing::breakdown('2353000000.00', $items);

        $this->assertSame(2_353_000_000, $breakdown['package']);
        $this->assertSame(2_353_000_000 + 1_176_500_000 + 181_000_000, $breakdown['total']);
        $this->assertSame([
            ['name' => 'Gala Dinner', 'quantity' => 1, 'price' => 1_176_500_000],
            ['name' => 'Shuttle Bus', 'quantity' => 2, 'price' => 181_000_000],
        ], $breakdown['addons']);
    }

    public function test_add_ons_without_a_price_are_listed_but_add_nothing(): void
    {
        $breakdown = DealPricing::breakdown(null, [$this->row('Coffee Break Logo', addon: true, checked: true, price: '')]);

        $this->assertSame(0, $breakdown['package']);
        $this->assertSame(0, $breakdown['total']);
        $this->assertSame([['name' => 'Coffee Break Logo', 'quantity' => 1, 'price' => null]], $breakdown['addons']);
    }

    /**
     * @return array{name: string, is_addon: bool, checked: bool, quantity: int|null, custom_price: string}
     */
    private function row(string $name, bool $addon, bool $checked, string $price, ?int $quantity = 1): array
    {
        return ['name' => $name, 'is_addon' => $addon, 'checked' => $checked, 'quantity' => $quantity, 'custom_price' => $price];
    }
}
