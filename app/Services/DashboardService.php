<?php

namespace App\Services;

use App\Enums\Currency;
use App\Enums\DealStatus;
use App\Enums\MaterialStatus;
use App\Enums\PaymentStatus;
use App\Models\Deal;
use App\Models\MaterialDeadline;
use App\Models\PaymentTerm;
use App\Support\Money;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Role-scoped aggregate summary. Pass null for global (J4U) or a doctor id to scope.
     *
     * @return array{
     *     dealsCount: int,
     *     draftCount: int,
     *     finalizedCount: int,
     *     totalCommitted: array<string, float>,
     *     paidAmount: array<string, float>,
     *     outstandingAmount: array<string, float>,
     *     materialReceived: int,
     *     materialTotal: int,
     * }
     */
    public function summary(?int $doctorId = null): array
    {
        $deals = Deal::query()
            ->when($doctorId !== null, fn ($q) => $q->where('doctor_id', $doctorId))
            ->get(['id', 'status', 'final_price', 'currency']);

        $dealIds = $deals->pluck('id');

        $terms = $dealIds->isEmpty()
            ? collect()
            : PaymentTerm::whereIn('deal_id', $dealIds)->get(['deal_id', 'amount', 'status']);

        // Amounts are kept per currency (IDR / USD), never converted.
        $currencyOf = $deals->mapWithKeys(fn (Deal $deal): array => [$deal->id => $deal->currency]);
        $termTotals = fn (PaymentStatus $status): array => Money::totals(
            $terms->where('status', $status),
            fn (PaymentTerm $term): string => $term->amount,
            fn (PaymentTerm $term): ?Currency => $currencyOf[$term->deal_id] ?? null,
        );

        $materials = $dealIds->isEmpty()
            ? collect()
            : MaterialDeadline::whereIn('deal_id', $dealIds)->get(['status']);

        return [
            'dealsCount' => $deals->count(),
            'draftCount' => $deals->where('status', DealStatus::Draft)->count(),
            'finalizedCount' => $deals->where('status', DealStatus::Finalized)->count(),
            'totalCommitted' => Money::totals(
                $deals->where('status', DealStatus::Finalized),
                fn (Deal $deal): string => $deal->final_price,
                fn (Deal $deal): Currency => $deal->currency,
            ),
            'paidAmount' => $termTotals(PaymentStatus::Paid),
            'outstandingAmount' => $termTotals(PaymentStatus::Pending),
            'materialReceived' => $materials->where('status', MaterialStatus::Received)->count(),
            'materialTotal' => $materials->count(),
        ];
    }

    /**
     * @return Collection<int, Deal>
     */
    public function recentDeals(?int $doctorId = null, int $limit = 5): Collection
    {
        return Deal::query()
            ->with(['sponsor', 'doctor', 'package'])
            ->withSum(['paymentTerms as paid_total' => fn ($q) => $q->where('status', PaymentStatus::Paid)], 'amount')
            ->when($doctorId !== null, fn ($q) => $q->where('doctor_id', $doctorId))
            ->latest()
            ->limit($limit)
            ->get();
    }
}
