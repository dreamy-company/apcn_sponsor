<?php

namespace App\Services;

use App\Enums\DealStatus;
use App\Exceptions\QuotaExceededException;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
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
     * Authoritative guard for a deal that takes (finalize) or changes (edit
     * after finalize) its slots. Must run inside a transaction that already
     * holds the deal's row lock: the package and items are locked in a fixed
     * order (package → items by id) so deals racing for the last slot are
     * serialized. Slots a finalized deal already holds are never refused, even
     * if the quota was lowered since.
     *
     * @param  array<int, int>  $units  item id => units wanted (0 = shared inclusion)
     *
     * @throws QuotaExceededException
     */
    public function assertAvailable(Deal $deal, ?int $packageId, array $units): void
    {
        // Lock everything before the first plain read, so the counts below
        // are taken after any competing deal has committed.
        $held = $this->held($deal);
        $package = $packageId !== null && $packageId !== $held['package']
            ? Package::whereKey($packageId)->lockForUpdate()->first()
            : null;
        $wanted = array_filter($units, fn (int $count, int $itemId): bool => $count > ($held['items'][$itemId] ?? 0), ARRAY_FILTER_USE_BOTH);
        $items = Item::whereIn('id', array_keys($wanted))->orderBy('id')->lockForUpdate()->get();

        if ($package?->quota !== null && $this->packageTakenCount($package->id, $deal->id) + 1 > $package->quota) {
            throw new QuotaExceededException(__('Package ":name" is at full quota (:quota).', [
                'name' => $package->name,
                'quota' => $package->quota,
            ]));
        }

        foreach ($items as $item) {
            if ($item->quota !== null && $this->itemTakenUnits($item->id, $deal->id) + $wanted[$item->id] > $item->quota) {
                throw new QuotaExceededException(__('Item ":name" is at full quota (:quota units).', [
                    'name' => $item->name,
                    'quota' => $item->quota,
                ]));
            }
        }
    }

    /**
     * Slots the deal already holds — only finalized deals hold any.
     *
     * @return array{package: int|null, items: array<int, int>}
     */
    public function held(?Deal $deal): array
    {
        return $deal?->status === DealStatus::Finalized
            ? ['package' => $deal->package_id, 'items' => $this->unitsOf($deal)]
            : ['package' => null, 'items' => []];
    }

    /**
     * Units per item on a deal (0 = shared inclusion).
     *
     * @return array<int, int>
     */
    public function unitsOf(Deal $deal): array
    {
        return DB::table('deal_items')
            ->where('deal_id', $deal->id)
            ->lockForUpdate()
            ->pluck('quantity', 'item_id')
            ->map(fn (mixed $quantity): int => (int) $quantity)
            ->all();
    }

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
