<?php

namespace Database\Seeders\Local;

use App\Actions\Deal\IssueInvoiceAction;
use App\Actions\Deal\SyncPaymentTermsAction;
use App\DTOs\Activity\ActivityContext;
use App\Enums\DealStatus;
use App\Enums\NoteChannel;
use App\Enums\PaymentStatus;
use App\Models\Deal;
use App\Models\PaymentTerm;
use App\Models\Sponsor;
use Illuminate\Database\Seeder;

/**
 * payment_terms after finalization:
 *  - PT Neuro Care's finalized deal is restructured from 2 terms to 4 (the
 *    paid first term is kept), as a sponsor would ask;
 *  - every paid term and the first term of each finalized deal gets its
 *    invoice number (INV-<deal number>-NN).
 */
class InvoiceSeeder extends Seeder
{
    public function run(SyncPaymentTermsAction $sync, IssueInvoiceAction $issue): void
    {
        $this->restructure($sync);

        $terms = PaymentTerm::query()
            ->whereNull('invoice_number')
            ->whereHas('deal', fn ($q) => $q->where('status', DealStatus::Finalized))
            ->orderBy('deal_id')
            ->orderBy('id')
            ->get()
            ->filter(fn (PaymentTerm $term): bool => $term->status === PaymentStatus::Paid
                || $term->id === PaymentTerm::where('deal_id', $term->deal_id)->min('id'));

        foreach ($terms as $term) {
            $issue->execute($term);
        }
    }

    private function restructure(SyncPaymentTermsAction $sync): void
    {
        $sponsorId = Sponsor::forCompanyName('PT Neuro Care')->id;

        $deal = Deal::query()
            ->where('sponsor_id', $sponsorId)
            ->where('status', DealStatus::Finalized)
            ->withCount('paymentTerms')
            ->first();

        if ($deal === null || $deal->payment_terms_count !== 2) {
            return;
        }

        [$first, $second] = $deal->paymentTerms()->orderBy('id')->get()->all();

        $sync->execute($deal, [
            ['id' => $first->id, 'description' => $first->description, 'due_date' => $first->due_date->toDateString(), 'amount' => (string) $first->amount],
            ['id' => $second->id, 'description' => 'Termin 2 (cicilan 1/3)', 'due_date' => now()->addMonths(2)->toDateString(), 'amount' => '250000000'],
            ['description' => 'Termin 3 (cicilan 2/3)', 'due_date' => now()->addMonths(4)->toDateString(), 'amount' => '250000000'],
            ['description' => 'Termin 4 (cicilan 3/3)', 'due_date' => now()->addMonths(6)->toDateString(), 'amount' => '224000000'],
        ], new ActivityContext('Sponsor asked to split the remaining payment into 3 installments.', 'Dr. Hendra', NoteChannel::WhatsApp));
    }
}
