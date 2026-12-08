<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\Enums\DealStatus;
use App\Exceptions\QuotaExceededException;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
use App\Services\QuotaService;
use App\Support\ActivityLogger;
use App\Support\DealSnapshot;
use Illuminate\Support\Facades\DB;

class FinalizeDealAction
{
    public function __construct(private readonly QuotaService $quota) {}

    /**
     * Finalize a deal. The DealObserver fires DealFinalized,
     * which generates the material checklist.
     *
     * Concurrency: the deal, its package and its quota-limited items are
     * locked (FOR UPDATE) before the quota check, so two deals racing for the
     * last slot are serialized and only one can take it. Locks are taken in a
     * fixed order (deal → package → items by id) to avoid deadlocks.
     *
     * The context (reason, source) is stamped on every ledger entry the
     * finalization writes, including the generated checklist.
     *
     * @throws QuotaExceededException when finalizing would exceed a quota.
     */
    public function execute(Deal $deal, ActivityContext $context): Deal
    {
        return ActivityLogger::withContext($context, fn (): Deal => DB::transaction(function () use ($deal): Deal {
            $locked = Deal::whereKey($deal->id)->lockForUpdate()->firstOrFail();

            // Already finalized (double click, second tab): nothing to do.
            if ($locked->status === DealStatus::Finalized) {
                return $deal->refresh();
            }

            $deal->load(['package', 'items']);

            $this->assertQuotaAvailable($deal);

            // Freeze the catalog as agreed: later package/item edits never touch this deal.
            DealSnapshot::capture($deal);

            $deal->update(['status' => DealStatus::Finalized, 'finalized_at' => now()]);

            return $deal;
        }));
    }

    /**
     * Authoritative quota guard: two drafts can both hold the last slot, but
     * only one may finalize into it.
     */
    protected function assertQuotaAvailable(Deal $deal): void
    {
        if ($deal->package !== null) {
            $package = Package::whereKey($deal->package->id)->lockForUpdate()->firstOrFail();

            if ($package->quota !== null) {
                $taken = $this->quota->packageTakenCount($package->id, $deal->id);

                if ($taken + 1 > $package->quota) {
                    throw new QuotaExceededException(
                        __('Package ":name" is at full quota (:quota).', [
                            'name' => $package->name,
                            'quota' => $package->quota,
                        ])
                    );
                }
            }
        }

        // Units requested per quota-limited item. Shared inclusions (NULL
        // quantity) are not sellable inventory and are skipped.
        $requested = $deal->items
            ->mapWithKeys(fn (Item $item): array => [
                $item->id => (int) ($item->getAttribute('pivot')->quantity ?? 0),
            ])
            ->filter(fn (int $units, int $itemId): bool => $units > 0
                && $deal->items->firstWhere('id', $itemId)?->quota !== null);

        if ($requested->isEmpty()) {
            return;
        }

        $items = Item::whereIn('id', $requested->keys())
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($items as $item) {
            if ($item->quota === null) {
                continue;
            }

            $taken = $this->quota->itemTakenUnits($item->id, $deal->id);

            if ($taken + $requested[$item->id] > $item->quota) {
                throw new QuotaExceededException(
                    __('Item ":name" is at full quota (:quota units).', [
                        'name' => $item->name,
                        'quota' => $item->quota,
                    ])
                );
            }
        }
    }
}
