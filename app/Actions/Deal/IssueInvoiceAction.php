<?php

namespace App\Actions\Deal;

use App\Models\Deal;
use App\Models\PaymentTerm;
use App\Support\ActivityLogger;
use App\Support\DealNumber;
use Illuminate\Support\Facades\DB;

class IssueInvoiceAction
{
    /**
     * Give a payment term its invoice number on first issue:
     * INV-<deal number>-NN, NN from the deal's own counter (locked, never
     * reused). Issuing again returns the same number. Logs
     * `payment_term.invoice_issued` once.
     */
    public function execute(PaymentTerm $term): PaymentTerm
    {
        if ($term->invoice_number !== null) {
            return $term;
        }

        return DB::transaction(function () use ($term): PaymentTerm {
            $deal = Deal::whereKey($term->deal_id)->lockForUpdate()->firstOrFail();

            /** @var PaymentTerm $locked */
            $locked = PaymentTerm::whereKey($term->id)->lockForUpdate()->firstOrFail();

            if ($locked->invoice_number !== null) {
                return $locked;
            }

            $sequence = $deal->last_invoice_number + 1;
            $number = 'INV-'.$deal->deal_number.'-'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
            $issuedAt = now(DealNumber::timezone())->toDateString();

            // Bookkeeping columns: written without observers, logged explicitly below.
            Deal::whereKey($deal->id)->update(['last_invoice_number' => $sequence]);
            PaymentTerm::whereKey($locked->id)->update([
                'invoice_number' => $number,
                'invoice_issued_at' => $issuedAt,
            ]);

            ActivityLogger::log($deal->id, 'payment_term.invoice_issued', [
                'payment_term_id' => $locked->id,
                'invoice_number' => $number,
                'amount' => (string) $locked->amount,
            ]);

            return $locked->refresh();
        });
    }
}
