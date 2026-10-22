<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot for package_item with typed casts.
 *
 * @property int $package_id
 * @property int $item_id
 * @property int|null $quantity
 */
class PackageItem extends Pivot
{
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }
}
