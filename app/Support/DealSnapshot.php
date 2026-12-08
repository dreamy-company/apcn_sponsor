<?php

namespace App\Support;

use App\Enums\DealStatus;
use App\Models\Deal;
use App\Models\Item;

/**
 * Copies the catalog (package name/price, item name/price/requires_material)
 * onto the deal, so later edits to a master package or item never change it.
 *
 * Captured while the deal is a draft (create / edit) and one last time at
 * finalization; once finalized the snapshot is frozen. Prices are read from
 * the catalog column of the deal's currency — never converted.
 *
 * Writes go through the query builder: a snapshot is bookkeeping, not a
 * user change, so it is not logged as one.
 */
final class DealSnapshot
{
    public static function capture(Deal $deal): void
    {
        if ($deal->status === DealStatus::Finalized) {
            return;
        }

        $deal->load(['package', 'items']);

        $package = $deal->package;
        $packageSnapshot = [
            'package_name' => $package?->name,
            'package_price' => $package?->priceFor($deal->currency),
        ];

        Deal::whereKey($deal->id)->update($packageSnapshot);
        $deal->forceFill($packageSnapshot)->syncOriginalAttributes(array_keys($packageSnapshot));

        $deal->items->each(function (Item $item) use ($deal): void {
            $deal->items()->newPivotStatement()
                ->where('deal_id', $deal->id)
                ->where('item_id', $item->id)
                ->update([
                    'item_name' => $item->name,
                    'unit_price' => $item->priceFor($deal->currency),
                    'requires_material' => $item->requires_material,
                ]);
        });

        $deal->unsetRelation('items');
    }
}
