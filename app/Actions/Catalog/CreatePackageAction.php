<?php

namespace App\Actions\Catalog;

use App\DTOs\Catalog\PackageData;
use App\Models\Package;
use Illuminate\Support\Facades\DB;

class CreatePackageAction
{
    public function execute(PackageData $data): Package
    {
        return DB::transaction(function () use ($data): Package {
            $package = Package::create([
                'name' => $data->name,
                'default_price' => $data->defaultPrice,
                'price_usd' => $data->priceUsd,
                'quota' => $data->quota,
            ]);

            $package->items()->sync($this->pivot($data));

            return $package;
        });
    }

    /**
     * @return array<int, array{quantity: int|null}>
     */
    protected function pivot(PackageData $data): array
    {
        return collect($data->itemIds)->mapWithKeys(fn (int $id): array => [
            $id => [
                'quantity' => array_key_exists($id, $data->itemQuantities)
                    ? $data->itemQuantities[$id]
                    : 1,
            ],
        ])->all();
    }
}
