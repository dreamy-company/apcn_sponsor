<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\ItemSharing;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $type
 * @property ItemSharing|null $sharing
 * @property int|null $quota
 * @property numeric-string|null $default_price Proposal price in IDR.
 * @property numeric-string|null $price_usd Proposal price in USD.
 * @property bool $requires_material
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'type', 'sharing', 'quota', 'default_price', 'price_usd', 'requires_material'])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /** @return BelongsToMany<Package, $this, PackageItem> */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'package_item')
            ->using(PackageItem::class)
            ->withPivot('quantity')
            ->withTimestamps();
    }

    /** @return BelongsToMany<Deal, $this, DealItem> */
    public function deals(): BelongsToMany
    {
        return $this->belongsToMany(Deal::class, 'deal_items')
            ->using(DealItem::class)
            ->withPivot(['is_addon', 'custom_price', 'quantity'])
            ->withTimestamps();
    }

    /** @return HasMany<MaterialDeadline, $this> */
    public function materialDeadlines(): HasMany
    {
        return $this->hasMany(MaterialDeadline::class);
    }

    /**
     * The proposal price in a currency: default_price (IDR) or price_usd.
     * Never converted — null when the catalog has no price in that currency.
     */
    public function priceFor(Currency|string|null $currency): ?string
    {
        $price = Currency::fromValue($currency) === Currency::USD ? $this->price_usd : $this->default_price;

        return $price !== null ? (string) $price : null;
    }

    protected function casts(): array
    {
        return [
            'sharing' => ItemSharing::class,
            'quota' => 'integer',
            'default_price' => 'decimal:2',
            'price_usd' => 'decimal:2',
            'requires_material' => 'boolean',
        ];
    }
}
