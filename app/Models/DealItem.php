<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot for deal_items with typed casts.
 *
 * @property int $deal_id
 * @property int $item_id
 * @property string|null $item_name Item name as agreed (snapshot).
 * @property string|null $unit_price Catalog unit price as agreed, in the deal currency (snapshot).
 * @property bool|null $requires_material As agreed (snapshot).
 * @property bool $is_addon
 * @property string|null $custom_price
 * @property int|null $quantity
 */
class DealItem extends Pivot
{
    protected function casts(): array
    {
        return [
            'is_addon' => 'boolean',
            'unit_price' => 'decimal:2',
            'requires_material' => 'boolean',
            'custom_price' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }
}
