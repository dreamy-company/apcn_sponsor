<?php

namespace App\Services;

use App\Enums\DealStatus;
use App\Models\Deal;
use Illuminate\Support\Facades\DB;

/**
 * Quota consumption is counted from FINALIZED deals only — drafts do not
 * reserve a slot (product decision). A null quota means unlimited.
 *
 * Item quota is measured in the item's own unit (booth units, banner points,
 * registration pax), so it sums `deal_items.quantity`. A NULL quantity is an
 * inclusion shared across the tier and therefore consumes nothing.
 * Package quota is counted in sponsors (one finalized deal = one slot).
 */
class QuotaService
{
    /**
     * Units of the item already taken by finalized deals.
     */
    public function itemTakenUnits(int $itemId, ?int $excludeDealId = null): int
    {
        return (int) DB::table('deal_items')
            ->join('deals', 'deals.id', '=', 'deal_items.deal_id')
            ->where('deals.status', DealStatus::Finalized->value)
            ->where('deal_items.item_id', $itemId)
            ->when($excludeDealId !== null, fn ($query) => $query->where('deal_items.deal_id', '!=', $excludeDealId))
            ->sum(DB::raw('COALESCE(deal_items.quantity, 0)'));
    }

    /**
     * Units taken per item id, for catalog lists and reports.
     *
     * @return array<int, int>
     */
    public function itemTakenUnitsByItem(?int $excludeDealId = null): array
    {
        return DB::table('deal_items')
            ->join('deals', 'deals.id', '=', 'deal_items.deal_id')
            ->where('deals.status', DealStatus::Finalized->value)
            ->when($excludeDealId !== null, fn ($query) => $query->where('deal_items.deal_id', '!=', $excludeDealId))
            ->groupBy('deal_items.item_id')
            ->selectRaw('deal_items.item_id as item_id, SUM(COALESCE(deal_items.quantity, 0)) as units')
            ->pluck('units', 'item_id')
            ->map(fn (mixed $units): int => (int) $units)
            ->all();
    }

    /**
     * How many finalized deals use the given package as their base tier.
     */
    public function packageTakenCount(int $packageId, ?int $excludeDealId = null): int
    {
        return Deal::query()
            ->where('status', DealStatus::Finalized)
            ->when($excludeDealId !== null, fn ($q) => $q->whereKeyNot($excludeDealId))
            ->where('package_id', $packageId)
            ->count();
    }

    /**
     * Finalized deals per package id, in one query (for forms and lists).
     *
     * @return array<int, int>
     */
    public function packageTakenCountsByPackage(?int $excludeDealId = null): array
    {
        return Deal::query()
            ->where('status', DealStatus::Finalized)
            ->whereNotNull('package_id')
            ->when($excludeDealId !== null, fn ($q) => $q->whereKeyNot($excludeDealId))
            ->groupBy('package_id')
            ->selectRaw('package_id, COUNT(*) as taken')
            ->pluck('taken', 'package_id')
            ->map(fn (mixed $taken): int => (int) $taken)
            ->all();
    }

    /**
     * An item/package is full when it has a quota and finalized deals have
     * reached it.
     */
    public function isFull(?int $quota, int $taken): bool
    {
        return $quota !== null && $taken >= $quota;
    }
}
