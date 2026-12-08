<?php

namespace App\Models;

use App\Enums\Currency;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $default_price Proposal price in IDR.
 * @property string|null $price_usd Proposal price in USD.
 * @property int|null $quota
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'default_price', 'price_usd', 'quota'])]
class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory;

    /** @return BelongsToMany<Item, $this, PackageItem> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'package_item')
            ->using(PackageItem::class)
            ->withPivot('quantity')
            ->withTimestamps();
    }

    /**
     * Units of the tier's own type included (booth, registration, ...).
     */
    public function unitsOfType(string $type): int
    {
        return (int) $this->items
            ->where('type', $type)
            ->sum(fn (Item $item): int => (int) ($item->getAttribute('pivot')->quantity ?? 0));
    }

    public function boothUnits(): int
    {
        return $this->unitsOfType('booth');
    }

    public function areaM2(): int
    {
        return $this->boothUnits() * 9;
    }

    public function compRegistrations(): int
    {
        return $this->unitsOfType('registration');
    }

    /** @return HasMany<Deal, $this> */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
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
            'default_price' => 'decimal:2',
            'price_usd' => 'decimal:2',
            'quota' => 'integer',
        ];
    }
}
