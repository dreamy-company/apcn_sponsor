<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\Enums\PaymentStatus;
use App\Models\PaymentTerm;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class MarkPaymentTermPaidAction
{
    /**
     * Mark a payment term as paid.
     */
    public function execute(PaymentTerm $paymentTerm, ActivityContext $context): PaymentTerm
    {
        return ActivityLogger::withContext($context, fn (): PaymentTerm => DB::transaction(function () use ($paymentTerm): PaymentTerm {
            $paymentTerm->update(['status' => PaymentStatus::Paid]);

            return $paymentTerm;
        }));
    }
}
