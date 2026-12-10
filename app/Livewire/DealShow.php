<?php

namespace App\Livewire;

use App\Actions\Deal\DeleteDealAssetAction;
use App\Actions\Deal\DeletePaymentProofAction;
use App\Actions\Deal\FinalizeDealAction;
use App\Actions\Deal\MarkMaterialReceivedAction;
use App\Actions\Deal\MarkPaymentTermPaidAction;
use App\Actions\Deal\SetMaterialDueDateAction;
use App\Actions\Deal\StoreDealAssetAction;
use App\Actions\Deal\UploadPaymentProofAction;
use App\Enums\MaterialStatus;
use App\Enums\NoteSection;
use App\Enums\PaymentStatus;
use App\Exceptions\QuotaExceededException;
use App\Livewire\Concerns\WithActivityReason;
use App\Models\Deal;
use App\Models\DealAsset;
use App\Models\MaterialDeadline;
use App\Models\PaymentTerm;
use App\Models\SponsorDocument;
use App\Services\DealAssetArchiver;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Mary\Traits\Toast;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DealShow extends Component
{
    use Toast, WithActivityReason, WithFileUploads;

    public Deal $deal;

    /** @var array<int, TemporaryUploadedFile> */
    public array $assets = [];

    /** @var array<int, string> Optional per-file names, keyed by index. */
    public array $assetNames = [];

    /** @var array<int, TemporaryUploadedFile> Transfer proof uploads, keyed by payment term id. */
    public array $proofUploads = [];

    /** Activity timeline filter: a NoteSection value, or '' for everything. */
    public string $logSection = '';

    public function mount(Deal $deal): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->deal = $deal->load([
            'sponsor.emails',
            'sponsor.contacts',
            'sponsor.documents',
            'doctor',
            'coDoctors',
            'package',
            'items',
            'paymentTerms',
            'materialDeadlines.item',
            'assets.uploadedBy',
            'activityLogs.user',
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function reasonActions(): array
    {
        return [
            'finalize' => __('Finalize this deal? The material checklist will be generated.'),
            'deleteAsset' => __('Remove this asset?'),
            'markPaymentPaid' => __('Mark this term as paid?'),
            'uploadProof' => __('Upload this transfer proof?'),
            'deleteProof' => __('Remove this transfer proof?'),
            'markMaterialReceived' => __('Mark this material as received?'),
            'setMaterialDueDate' => __('Change this material due date?'),
        ];
    }

    #[On('note-added')]
    public function refreshActivity(): void
    {
        $this->deal->load('activityLogs.user');
    }

    public function finalize(): void
    {
        $this->authorizeJ4u();

        $context = $this->activityContext();

        try {
            app(FinalizeDealAction::class)->execute($this->deal, $context);
        } catch (QuotaExceededException $e) {
            $this->closeReasonModal();
            $this->error($e->getMessage());

            return;
        }

        $this->closeReasonModal();
        $this->deal->refresh();

        $this->success(__('Deal finalized — material checklist generated.'));
    }

    public function uploadAssets(): void
    {
        $this->authorizeJ4u();

        $this->validate([
            'assets' => ['array'],
            'assets.*' => DealAsset::uploadRules(),
            'assetNames.*' => ['nullable', 'string', 'max:255'],
        ]);

        $uploaderId = auth()->id() !== null ? (int) auth()->id() : null;

        foreach ($this->assets as $i => $file) {
            app(StoreDealAssetAction::class)->execute($this->deal, $file, $uploaderId, $this->assetNames[$i] ?? null);
        }

        $this->assets = [];
        $this->assetNames = [];
        $this->deal->load('assets.uploadedBy');

        $this->success(__('Assets uploaded.'));
    }

    public function deleteAsset(int $assetId): void
    {
        $this->authorizeJ4u();

        $asset = DealAsset::findOrFail($assetId);
        abort_unless($asset->deal_id === $this->deal->id, 403);

        app(DeleteDealAssetAction::class)->execute($asset, $this->activityContext());

        $this->closeReasonModal();
        $this->deal->load('assets.uploadedBy', 'activityLogs.user');

        $this->success(__('Asset removed.'));
    }

    public function downloadAsset(int $assetId): StreamedResponse
    {
        $this->authorizeJ4u();

        $asset = DealAsset::findOrFail($assetId);
        abort_unless($asset->deal_id === $this->deal->id, 403);

        return Storage::disk($asset->disk)->download($asset->path, $asset->downloadName());
    }

    public function downloadAll(): ?BinaryFileResponse
    {
        $this->authorizeJ4u();

        $path = app(DealAssetArchiver::class)->zip($this->deal);

        if ($path === null) {
            $this->error(__('No assets to download.'));

            return null;
        }

        return response()->download($path, $this->deal->deal_number.'-assets.zip')->deleteFileAfterSend();
    }

    public function markPaymentPaid(int $paymentTermId): void
    {
        $this->authorizeJ4u();

        $term = PaymentTerm::findOrFail($paymentTermId);
        abort_unless($term->deal_id === $this->deal->id, 403);

        app(MarkPaymentTermPaidAction::class)->execute($term, $this->activityContext());

        $this->closeReasonModal();
        $this->deal->refresh();

        $this->success(__('Payment term marked as paid.'));
    }

    /**
     * Check the chosen file first, then ask why before storing it.
     */
    public function requestProofUpload(int $paymentTermId): void
    {
        $this->authorizeJ4u();

        $this->dealPaymentTerm($paymentTermId);

        $this->validate([
            "proofUploads.$paymentTermId" => ['required', 'file', 'max:51200', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        $this->askReason('uploadProof', $paymentTermId);
    }

    public function uploadProof(int $paymentTermId): void
    {
        $this->authorizeJ4u();

        $term = $this->dealPaymentTerm($paymentTermId);

        $this->validate([
            "proofUploads.$paymentTermId" => ['required', 'file', 'max:51200', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        app(UploadPaymentProofAction::class)->execute($term, $this->proofUploads[$paymentTermId], $this->activityContext());

        unset($this->proofUploads[$paymentTermId]);
        $this->closeReasonModal();
        $this->deal->load('paymentTerms', 'activityLogs.user');

        $this->success(__('Transfer proof uploaded.'));
    }

    public function deleteProof(int $paymentTermId): void
    {
        $this->authorizeJ4u();

        app(DeletePaymentProofAction::class)->execute($this->dealPaymentTerm($paymentTermId), $this->activityContext());

        $this->closeReasonModal();
        $this->deal->load('paymentTerms', 'activityLogs.user');

        $this->success(__('Transfer proof removed.'));
    }

    /**
     * Download a supporting document of this deal's company (tracing).
     */
    public function downloadDocument(int $documentId): StreamedResponse
    {
        $this->authorizeJ4u();

        return SponsorDocument::query()
            ->where('sponsor_id', $this->deal->sponsor_id)
            ->findOrFail($documentId)
            ->download();
    }

    public function downloadProof(int $paymentTermId): StreamedResponse
    {
        $this->authorizeJ4u();

        return $this->dealPaymentTerm($paymentTermId)->downloadProof();
    }

    public function markMaterialReceived(int $materialDeadlineId): void
    {
        $this->authorizeJ4u();

        $deadline = MaterialDeadline::findOrFail($materialDeadlineId);
        abort_unless($deadline->deal_id === $this->deal->id, 403);

        app(MarkMaterialReceivedAction::class)->execute($deadline, $this->activityContext());

        $this->closeReasonModal();
        $this->deal->refresh();

        $this->success(__('Material marked as received.'));
    }

    /**
     * Set or clear a material's due date (FR-20). Empty string clears it.
     */
    public function setMaterialDueDate(int $materialDeadlineId, ?string $dueDate = null): void
    {
        $this->authorizeJ4u();

        $deadline = MaterialDeadline::findOrFail($materialDeadlineId);
        abort_unless($deadline->deal_id === $this->deal->id, 403);

        $dueDate = ($dueDate === null || trim($dueDate) === '') ? null : $dueDate;

        $validator = validator(['dueDate' => $dueDate], ['dueDate' => ['nullable', 'date_format:Y-m-d']]);

        if ($validator->fails()) {
            $this->cancelReason();
            $this->error(__('Invalid due date.'));

            return;
        }

        app(SetMaterialDueDateAction::class)->execute($deadline, $dueDate, $this->activityContext());

        $this->closeReasonModal();
        $this->deal->load('materialDeadlines.item', 'activityLogs.user');

        $this->success($dueDate === null ? __('Due date cleared.') : __('Due date saved.'));
    }

    public function render(): View
    {
        $paymentTerms = $this->deal->paymentTerms;
        $materialDeadlines = $this->deal->materialDeadlines;

        $activityLogs = $this->deal->activityLogs->sortByDesc('id')->values();

        if (($section = NoteSection::tryFrom($this->logSection)) !== null) {
            $activityLogs = $activityLogs->filter(fn ($log): bool => $log->section() === $section)->values();
        }

        return view('livewire.deal-show', [
            'activityLogs' => $activityLogs,
            // Latest change of any kind (terms, proofs, materials, notes, …), renumbering aside.
            'lastActivity' => $this->deal->activityLogs->where('action', '!=', 'deal.renumbered')->sortByDesc('id')->first(),
            'noteSections' => NoteSection::cases(),
            'totalPaid' => $paymentTerms->where('status', PaymentStatus::Paid)->sum('amount'),
            'totalTerms' => $paymentTerms->sum('amount'),
            'materialReceived' => $materialDeadlines->where('status', MaterialStatus::Received)->count(),
            'materialCount' => $materialDeadlines->count(),
        ]);
    }

    protected function authorizeJ4u(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);
    }

    protected function dealPaymentTerm(int $paymentTermId): PaymentTerm
    {
        $term = PaymentTerm::findOrFail($paymentTermId);
        abort_unless($term->deal_id === $this->deal->id, 403);

        return $term;
    }
}
