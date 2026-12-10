<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\DTOs\Deal\DealData;
use App\Enums\DealStatus;
use App\Exceptions\PaymentTermLockedException;
use App\Exceptions\QuotaExceededException;
use App\Listeners\GenerateMaterialDeadlines;
use App\Models\Deal;
use App\Models\PaymentTerm;
use App\Models\Sponsor;
use App\Services\QuotaService;
use App\Support\ActivityLogger;
use App\Support\DealSnapshot;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateDealAction
{
    public function __construct(
        private readonly QuotaService $quota,
        private readonly SyncPaymentTermsAction $syncTerms,
        private readonly SyncDealDoctorsAction $syncDoctors,
        private readonly GenerateMaterialDeadlines $materials,
    ) {}

    /**
     * Update a deal: sponsor info, base package, items, and payment terms.
     *
     * A finalized deal stays finalized (BR-05), and what it already committed
     * to is protected: the quota is re-checked for anything it takes extra,
     * paid terms and transfer proofs are locked, agreed catalog names/prices
     * of existing lines are kept, and new items join the material checklist.
     *
     * @throws QuotaExceededException when a finalized deal would exceed a quota.
     * @throws PaymentTermLockedException when a finalized deal's paid term would change.
     */
    public function execute(Deal $deal, DealData $data, ActivityContext $context): Deal
    {
        return ActivityLogger::withContext($context, fn (): Deal => DB::transaction(function () use ($deal, $data, $context): Deal {
            // The status is read under a row lock: the deal may have been
            // finalized in another tab since the form was opened.
            $current = Deal::whereKey($deal->id)->lockForUpdate()->firstOrFail();
            $finalized = $current->status === DealStatus::Finalized;
            $currencyChanged = $current->currency !== $data->currency;
            $packageChanged = $current->package_id !== $data->packageId;

            if ($finalized) {
                $this->quota->assertAvailable($current, $data->packageId, $this->units($data->items));

                if ($currencyChanged) {
                    $this->assertNothingPaid($current);
                }
            }

            $deal->refresh();
            $previousSponsorId = $deal->sponsor_id;

            // Resolve the sponsor by company name (it may have changed). A company
            // is a single sponsor, so repoint the deal rather than renaming a shared
            // sponsor. PIC is refreshed to the latest details.
            $sponsor = Sponsor::forCompanyName($data->companyName);
            $sponsor->fill([
                'pic_name' => $data->picName,
                'pic_contact' => $data->picContact,
            ]);

            if ($sponsor->exists && ($sponsorChanges = ActivityLogger::changes($sponsor)) !== []) {
                ActivityLogger::log($deal->id, 'sponsor.updated', $sponsorChanges);
            }

            $sponsor->save();

            $doctorsBefore = $deal->doctorNameList();

            $deal->update([
                'doctor_id' => $data->doctorId,
                'sponsor_id' => $sponsor->id,
                'package_id' => $data->packageId,
                'final_price' => $data->finalPrice,
                'currency' => $data->currency,
            ]);

            $this->syncDoctors->execute($deal, $data->coDoctorIds, $doctorsBefore);

            // Clean up the previous sponsor if it is now orphaned.
            if ($previousSponsorId !== $sponsor->id) {
                // A sponsor with its own notes or ledger entries is kept: that history must stay.
                Sponsor::whereKey($previousSponsorId)
                    ->whereDoesntHave('deals')
                    ->whereDoesntHave('notes')
                    ->whereDoesntHave('activityLogs')
                    ->whereDoesntHave('documents')
                    ->delete();
            }

            $itemsBefore = ActivityLogger::dealItemLabels($deal);
            $itemIdsBefore = array_keys($this->quota->unitsOf($deal));
            $this->syncItems($deal, $data->items);

            if ($finalized) {
                DealSnapshot::captureEdit($deal, $packageChanged, $currencyChanged, $itemIdsBefore);
            } else {
                DealSnapshot::capture($deal);
            }

            ActivityLogger::logItemChanges($deal, $itemsBefore);

            if ($finalized) {
                $this->syncTerms->execute($deal, array_values($data->paymentTerms), $context);
                $this->materials->generate($deal);
            } else {
                $this->syncPaymentTerms($deal, $data->paymentTerms);
            }

            return $deal;
        }));
    }

    /**
     * Units wanted per item (0 = shared inclusion), as syncItems() stores them.
     *
     * @param  array<int, array{item_id: int, is_addon: bool, custom_price: string|null, quantity?: int|null}>  $items
     * @return array<int, int>
     */
    protected function units(array $items): array
    {
        return collect($items)->mapWithKeys(fn (array $item): array => [
            $item['item_id'] => (int) (array_key_exists('quantity', $item) ? $item['quantity'] : 1),
        ])->all();
    }

    /**
     * Amounts are never converted, so switching currency would turn money
     * already received into a different sum.
     */
    protected function assertNothingPaid(Deal $deal): void
    {
        $paid = $deal->paymentTerms()->lockForUpdate()->get()->filter($this->syncTerms->isSettled(...));

        if ($paid->isNotEmpty()) {
            throw new PaymentTermLockedException(__('The currency cannot be changed: a payment term is already paid.'));
        }
    }

    /**
     * @param  array<int, array{item_id: int, is_addon: bool, custom_price: string|null, quantity?: int|null}>  $items
     */
    protected function syncItems(Deal $deal, array $items): void
    {
        $pivot = collect($items)->mapWithKeys(fn (array $item): array => [
            $item['item_id'] => [
                'is_addon' => $item['is_addon'],
                'custom_price' => $item['custom_price'] !== '' && $item['custom_price'] !== null
                    ? $item['custom_price']
                    : null,
                'quantity' => array_key_exists('quantity', $item) ? $item['quantity'] : 1,
            ],
        ])->all();

        $deal->items()->sync($pivot);
    }

    /**
     * Sync terms by id so existing terms keep their paid status and transfer
     * proof: rows with a known id are updated, rows without one are created,
     * and terms missing from the form are deleted (proof file removed after
     * commit). Ids that belong to another deal are treated as new rows.
     *
     * @param  array<int, array{id?: int|string|null, description: string, due_date: string, amount: string}>  $terms
     */
    protected function syncPaymentTerms(Deal $deal, array $terms): void
    {
        $existing = $deal->paymentTerms()->get()->keyBy('id');
        $kept = [];

        foreach ($terms as $term) {
            $attributes = Arr::only($term, ['description', 'due_date', 'amount']);
            $id = isset($term['id']) && $term['id'] !== '' ? (int) $term['id'] : null;

            if ($id !== null && $existing->has($id) && ! in_array($id, $kept, true)) {
                $existing->get($id)?->update($attributes);
                $kept[] = $id;

                continue;
            }

            $deal->paymentTerms()->create($attributes);
        }

        $existing->except($kept)->each(function (PaymentTerm $removed): void {
            if ($removed->proof_path !== null) {
                $disk = $removed->proof_disk ?? 'public';
                $path = $removed->proof_path;

                DB::afterCommit(fn () => Storage::disk($disk)->delete($path));
            }

            $removed->delete();
        });
    }
}
