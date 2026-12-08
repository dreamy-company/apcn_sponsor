<?php

namespace App\Http\Controllers;

use App\Actions\Deal\IssueInvoiceAction;
use App\Models\Deal;
use App\Models\PaymentTerm;
use App\Support\InvoiceSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    /**
     * Download the invoice PDF of one payment term. The amount is the term's
     * amount, in the deal's currency, exactly as agreed — no VAT (PPN) line,
     * no tax invoice.
     */
    public function download(Deal $deal, PaymentTerm $term, IssueInvoiceAction $issue): Response
    {
        abort_unless(auth()->user()?->isJ4u(), 403);
        abort_unless($term->deal_id === $deal->id, 404);

        $term = $issue->execute($term);
        $deal->load(['sponsor', 'items', 'package', 'paymentTerms']);

        $pdf = Pdf::loadView('pdf.invoice', [
            'deal' => $deal,
            'term' => $term,
            'termIndex' => $deal->paymentTerms->search(fn (PaymentTerm $t): bool => $t->id === $term->id) + 1,
            'termCount' => $deal->paymentTerms->count(),
            'issuer' => InvoiceSettings::all(),
        ])->setPaper('a4');

        return $pdf->download($term->invoice_number.'.pdf');
    }
}
