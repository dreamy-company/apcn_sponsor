<?php

namespace App\Observers;

use App\Models\PaymentTerm;
use App\Support\ActivityLogger;

class PaymentTermObserver
{
    /**
     * Handle the PaymentTerm "created" event.
     */
    public function created(PaymentTerm $paymentTerm): void
    {
        ActivityLogger::log($paymentTerm->deal_id, 'payment_term.created', $paymentTerm->getAttributes());
    }

    /**
     * Handle the PaymentTerm "updated" event.
     */
    public function updated(PaymentTerm $paymentTerm): void
    {
        $changes = ActivityLogger::changes($paymentTerm);

        if ($changes !== []) {
            ActivityLogger::log($paymentTerm->deal_id, 'payment_term.updated', $changes);
        }
    }

    /**
     * Handle the PaymentTerm "deleted" event (a term removed while editing a draft).
     */
    public function deleted(PaymentTerm $paymentTerm): void
    {
        ActivityLogger::log($paymentTerm->deal_id, 'payment_term.deleted', [
            'description' => ['old' => $paymentTerm->description, 'new' => null],
            'amount' => ['old' => $paymentTerm->amount, 'new' => null],
            'status' => ['old' => ActivityLogger::scalarize($paymentTerm->status), 'new' => null],
            'proof' => ['old' => $paymentTerm->proof_original_name, 'new' => null],
        ]);
    }
}
