<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentTermLockedException;
use App\Models\Deal;
use App\Models\PaymentTerm;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class SyncPaymentTermsAction
{
    /**
     * Restructure a deal's payment terms — at any status, finalized included
     * (e.g. 2 terms become 4 at the sponsor's request) — without recreating the
     * deal. Terms are synced by id: known ids are updated, rows without one are
     * added, missing ones removed.
     *
     * A term that is paid or has a transfer proof is settled: it cannot be
     * removed and its amount cannot change (its description and due date can).
     * Each change is logged by PaymentTermObserver with the given reason, plus
     * one `payment_term.restructured` summary entry.
     *
     * @param  list<array{id?: int|string|null, description: string, due_date: string, amount: string}>  $terms
     *
     * @throws PaymentTermLockedException when a settled term would be removed or re-priced.
     */
    public function execute(Deal $deal, array $terms, ActivityContext $context): Deal
    {
        return ActivityLogger::withContext($context, fn (): Deal => DB::transaction(function () use ($deal, $terms): Deal {
            Deal::whereKey($deal->id)->lockForUpdate()->firstOrFail();

            $existing = $deal->paymentTerms()->lockForUpdate()->get()->keyBy('id');
            $before = $this->labels($existing->values()->all(), $deal);
            $kept = [];

            foreach ($terms as $term) {
                $id = isset($term['id']) && $term['id'] !== '' ? (int) $term['id'] : null;
                $attributes = [
                    'description' => trim($term['description']),
                    'due_date' => $term['due_date'],
                    'amount' => $term['amount'],
                ];

                /** @var PaymentTerm|null $current */
                $current = $id !== null && ! in_array($id, $kept, true) ? $existing->get($id) : null;

                if ($current === null) {
                    $deal->paymentTerms()->create($attributes);

                    continue;
                }

                if ($this->isSettled($current) && (float) $current->amount !== (float) $attributes['amount']) {
                    throw new PaymentTermLockedException(__('":term" is already paid — its amount cannot be changed.', ['term' => $current->description]));
                }

                $current->update($attributes);
                $kept[] = $current->id;
            }

            foreach ($existing->except($kept) as $removed) {
                if ($this->isSettled($removed)) {
                    throw new PaymentTermLockedException(__('":term" is already paid — it cannot be removed.', ['term' => $removed->description]));
                }

                $removed->delete();
            }

            $after = $this->labels($deal->paymentTerms()->get()->all(), $deal);

            if ($before !== $after) {
                ActivityLogger::log($deal->id, 'payment_term.restructured', [
                    'terms' => ['old' => $before, 'new' => $after],
                ]);
            }

            return $deal;
        }));
    }

    /**
     * Paid, or carrying a transfer proof: the money (or its evidence) exists.
     */
    public function isSettled(PaymentTerm $term): bool
    {
        return $term->status === PaymentStatus::Paid || $term->proof_path !== null;
    }

    /**
     * "Term 1 · 30 Jan 2027 · USD 30,000.00" per term, for the summary entry.
     *
     * @param  array<int, PaymentTerm>  $terms
     * @return list<string>
     */
    protected function labels(array $terms, Deal $deal): array
    {
        return array_values(array_map(
            fn (PaymentTerm $term): string => $term->description.' · '.$term->due_date->format('d M Y').' · '.$deal->money($term->amount),
            $terms,
        ));
    }
}
