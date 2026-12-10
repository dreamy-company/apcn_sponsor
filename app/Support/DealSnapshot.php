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
 * finalization; once finalized the snapshot is frozen, except for what an
 * edit of the finalized deal actually changes (captureEdit). Prices are read
 * from the catalog column of the deal's currency — never converted.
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

        self::writePackage($deal, [
            'package_name' => $deal->package?->name,
            'package_price' => $deal->package?->priceFor($deal->currency),
        ]);

        $deal->items->each(fn (Item $item) => self::writeItem($deal, $item, pricesOnly: false));

        $deal->unsetRelation('items');
    }

    /**
     * After editing a finalized deal: snapshot only the newly chosen package
     * and newly added items. Lines that were already there keep what was
     * agreed — unless the currency changed, which re-reads their list price.
     *
     * @param  list<int>  $previousItemIds
     */
    public static function captureEdit(Deal $deal, bool $packageChanged, bool $currencyChanged, array $previousItemIds): void
    {
        $deal->load(['package', 'items']);

        $package = [];

        if ($packageChanged) {
            $package['package_name'] = $deal->package?->name;
        }

        if ($packageChanged || $currencyChanged) {
            $package['package_price'] = $deal->package?->priceFor($deal->currency);
        }

        self::writePackage($deal, $package);

        foreach ($deal->items as $item) {
            $isNew = ! in_array($item->id, $previousItemIds, true);

            if ($isNew || $currencyChanged) {
                self::writeItem($deal, $item, pricesOnly: ! $isNew);
            }
        }

        $deal->unsetRelation('items');
    }

    /**
     * @param  array<string, string|null>  $snapshot
     */
    private static function writePackage(Deal $deal, array $snapshot): void
    {
        if ($snapshot === []) {
            return;
        }

        Deal::whereKey($deal->id)->update($snapshot);
        $deal->forceFill($snapshot)->syncOriginalAttributes(array_keys($snapshot));
    }

    private static function writeItem(Deal $deal, Item $item, bool $pricesOnly): void
    {
        $snapshot = ['unit_price' => $item->priceFor($deal->currency)];

        if (! $pricesOnly) {
            $snapshot += [
                'item_name' => $item->name,
                'requires_material' => $item->requires_material,
            ];
        }

        $deal->items()->newPivotStatement()
            ->where('deal_id', $deal->id)
            ->where('item_id', $item->id)
            ->update($snapshot);
    }
}
