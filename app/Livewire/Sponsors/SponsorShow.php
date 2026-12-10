<?php

namespace App\Livewire\Sponsors;

use App\Actions\Deal\DeleteDealAssetAction;
use App\Actions\Deal\StoreDealAssetAction;
use App\Actions\Sponsor\StoreSponsorDocumentAction;
use App\Actions\Sponsor\UpdateSponsorDriveLinkAction;
use App\Enums\Currency;
use App\Enums\PaymentStatus;
use App\Enums\SponsorDocumentType;
use App\Livewire\Concerns\WithActivityReason;
use App\Models\ActivityLog;
use App\Models\Deal;
use App\Models\DealAsset;
use App\Models\Package;
use App\Models\Sponsor;
use App\Models\SponsorDocument;
use App\Services\DealAssetArchiver;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Mary\Traits\Toast;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SponsorShow extends Component
{
    use Toast, WithActivityReason, WithFileUploads;

    public Sponsor $sponsor;

    /**
     * Uploaded files keyed by deal id (each deal row has its own uploader).
     *
     * @var array<int, array<int, TemporaryUploadedFile>>
     */
    public array $dealAssets = [];

    /**
     * Optional per-file names keyed by [dealId][fileIndex].
     *
     * @var array<int, array<int, string>>
     */
    public array $dealAssetNames = [];

    /** Supporting document being uploaded by J4U. */
    public ?TemporaryUploadedFile $documentUpload = null;

    public string $documentType = 'letter_of_agreement';

    public string $documentName = '';

    /** Google Drive link being edited. */
    public string $driveUrl = '';

    public bool $editingDrive = false;

    public function mount(Sponsor $sponsor): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->sponsor = $sponsor;
        $this->driveUrl = (string) $sponsor->drive_url;
    }

    public function editDriveLink(): void
    {
        $this->authorizeJ4u();

        $this->driveUrl = (string) $this->sponsor->drive_url;
        $this->resetValidation('driveUrl');
        $this->editingDrive = true;
    }

    public function cancelDriveLink(): void
    {
        $this->driveUrl = (string) $this->sponsor->drive_url;
        $this->resetValidation('driveUrl');
        $this->editingDrive = false;
    }

    public function saveDriveLink(): void
    {
        $this->authorizeJ4u();

        $this->validate([
            'driveUrl' => ['nullable', 'string', 'max:2048', 'url:https'],
        ], [], ['driveUrl' => __('Google Drive link')]);

        app(UpdateSponsorDriveLinkAction::class)->execute($this->sponsor, $this->driveUrl);

        $this->sponsor->refresh();
        $this->driveUrl = (string) $this->sponsor->drive_url;
        $this->editingDrive = false;

        $this->success(__('Google Drive link saved.'));
    }

    /**
     * @return array<string, string>
     */
    protected function reasonActions(): array
    {
        return [
            'deleteAsset' => __('Remove this asset?'),
            'deleteDocument' => __('Remove this supporting document?'),
        ];
    }

    /**
     * The timeline is rendered from the database; re-render after a note.
     */
    #[On('note-added')]
    public function refreshActivity(): void {}

    public function uploadAssets(int $dealId): void
    {
        $this->authorizeJ4u();

        $deal = $this->sponsorDeal($dealId);

        $this->validate([
            "dealAssets.$dealId" => ['array'],
            "dealAssets.$dealId.*" => DealAsset::uploadRules(),
        ]);

        $uploaderId = auth()->id() !== null ? (int) auth()->id() : null;

        foreach ($this->dealAssets[$dealId] ?? [] as $i => $file) {
            app(StoreDealAssetAction::class)->execute($deal, $file, $uploaderId, $this->dealAssetNames[$dealId][$i] ?? null);
        }

        unset($this->dealAssets[$dealId], $this->dealAssetNames[$dealId]);

        $this->success(__('Assets uploaded.'));
    }

    public function deleteAsset(int $assetId): void
    {
        $this->authorizeJ4u();

        app(DeleteDealAssetAction::class)->execute($this->sponsorAsset($assetId), $this->activityContext());

        $this->closeReasonModal();

        $this->success(__('Asset removed.'));
    }

    public function uploadDocument(): void
    {
        $this->authorizeJ4u();

        $this->validate([
            'documentUpload' => ['required', ...SponsorDocument::uploadRules()],
            'documentType' => ['required', Rule::enum(SponsorDocumentType::class)],
            'documentName' => ['nullable', 'string', 'max:255'],
        ], [], ['documentUpload' => __('document')]);

        app(StoreSponsorDocumentAction::class)->store(
            $this->sponsor,
            $this->documentUpload,
            SponsorDocumentType::from($this->documentType),
            $this->documentName,
            auth()->user()->id,
        );

        $this->reset('documentUpload', 'documentName');
        $this->documentType = SponsorDocumentType::LetterOfAgreement->value;

        $this->success(__('Document uploaded.'));
    }

    public function downloadDocument(int $documentId): StreamedResponse
    {
        $this->authorizeJ4u();

        return $this->sponsorDocument($documentId)->download();
    }

    public function deleteDocument(int $documentId): void
    {
        $this->authorizeJ4u();

        app(StoreSponsorDocumentAction::class)->delete($this->sponsorDocument($documentId), $this->activityContext());

        $this->closeReasonModal();

        $this->success(__('Document removed.'));
    }

    protected function sponsorDocument(int $documentId): SponsorDocument
    {
        return SponsorDocument::query()->where('sponsor_id', $this->sponsor->id)->findOrFail($documentId);
    }

    public function downloadAsset(int $assetId): StreamedResponse
    {
        $this->authorizeJ4u();

        $asset = $this->sponsorAsset($assetId);

        return Storage::disk($asset->disk)->download($asset->path, $asset->downloadName());
    }

    public function downloadAll(int $dealId): ?BinaryFileResponse
    {
        $this->authorizeJ4u();

        $deal = $this->sponsorDeal($dealId);

        $path = app(DealAssetArchiver::class)->zip($deal);

        if ($path === null) {
            $this->error(__('No assets to download.'));

            return null;
        }

        return response()->download($path, $deal->deal_number.'-assets.zip')->deleteFileAfterSend();
    }

    public function render(): View
    {
        $deals = $this->sponsor->deals()
            ->with(['package', 'items', 'paymentTerms', 'assets.uploadedBy', 'doctor', 'coDoctors'])
            ->latest()
            ->get();

        $items = $deals->flatMap->items
            ->unique('id')
            ->sortBy('name')
            ->values();

        // The sponsor's own entries plus every entry of its deals, newest first.
        $activityLogs = ActivityLog::query()
            ->where('sponsor_id', $this->sponsor->id)
            ->orWhereIn('deal_id', $deals->modelKeys())
            ->with(['user', 'deal'])
            ->latest('id')
            ->limit(200)
            ->get();

        return view('livewire.sponsors.sponsor-show', [
            'activityLogs' => $activityLogs,
            'deals' => $deals,
            'items' => $items,
            'totalValue' => Money::formatTotals(Money::totals($deals, fn (Deal $d): string => $d->final_price, fn (Deal $d): Currency => $d->currency)),
            'assetsCount' => $deals->sum(fn (Deal $d): int => $d->assets->count()),
            'topPackage' => $deals->map(fn (Deal $deal): ?Package => $deal->package)->filter()
                ->sortByDesc(fn (Package $package): float => (float) $package->default_price)->first(),
            'paidStatus' => PaymentStatus::Paid,
        ]);
    }

    protected function sponsorDeal(int $dealId): Deal
    {
        $deal = Deal::findOrFail($dealId);
        abort_unless($deal->sponsor_id === $this->sponsor->id, 403);

        return $deal;
    }

    protected function sponsorAsset(int $assetId): DealAsset
    {
        $asset = DealAsset::with('deal')->findOrFail($assetId);
        abort_unless($asset->deal->sponsor_id === $this->sponsor->id, 403);

        return $asset;
    }

    protected function authorizeJ4u(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);
    }
}
