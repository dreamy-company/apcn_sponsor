<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\Enums\DealStatus;
use App\Exceptions\QuotaExceededException;
use App\Models\Deal;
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

            // Two drafts can both hold the last slot, but only one may finalize into it.
            $this->quota->assertAvailable($locked, $locked->package_id, $this->quota->unitsOf($locked));

            $deal->load(['package', 'items']);

            // Freeze the catalog as agreed: later package/item edits never touch this deal.
            DealSnapshot::capture($deal);

            $deal->update(['status' => DealStatus::Finalized, 'finalized_at' => now()]);

            return $deal;
        }));
    }
}
