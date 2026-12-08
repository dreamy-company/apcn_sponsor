<?php

namespace Database\Seeders\Local;

use App\Actions\Deal\MarkPaymentTermPaidAction;
use App\Actions\Deal\UploadPaymentProofAction;
use App\DTOs\Activity\ActivityContext;
use App\Enums\DealStatus;
use App\Enums\NoteChannel;
use App\Enums\PaymentStatus;
use App\Models\Deal;
use App\Models\PaymentTerm;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * payment_terms: the terms themselves come with their deals (DealSeeder).
 * Here, on finalized deals, the first term is marked paid with a transfer
 * proof once its due date has passed. Later past-due terms stay pending, so
 * the overdue state is covered too (e.g. PT Medika Nusantara's second term).
 */
class PaymentTermSeeder extends Seeder
{
    public function run(MarkPaymentTermPaidAction $markPaid, UploadPaymentProofAction $uploadProof): void
    {
        $deals = Deal::query()
            ->where('status', DealStatus::Finalized)
            ->with(['paymentTerms' => fn ($query) => $query->orderBy('id')])
            ->get();

        foreach ($deals as $deal) {
            /** @var PaymentTerm|null $first */
            $first = $deal->paymentTerms->first();

            if ($first === null || $first->due_date->isFuture()) {
                continue;
            }

            if ($first->status !== PaymentStatus::Paid) {
                $markPaid->execute($first, new ActivityContext('Transfer confirmed by finance.', null, NoteChannel::Email));
            }

            if ($first->proof_path === null) {
                $uploadProof->execute($first, UploadedFile::fake()->createWithContent(
                    "bukti-transfer-{$deal->deal_number}.pdf",
                    LocalFiles::pdf("Bukti transfer {$deal->deal_number} - {$first->description}"),
                ), new ActivityContext('Transfer proof sent by the sponsor.', null, NoteChannel::Email));
            }
        }
    }
}
