<?php

namespace App\Livewire;

use App\Actions\Deal\CreateDealAction;
use App\Actions\Deal\StoreDealAssetAction;
use App\Actions\Deal\SyncPaymentTermsAction;
use App\Actions\Deal\UpdateDealAction;
use App\Actions\Doctor\CreateDoctorAction;
use App\Actions\Note\AddNoteAction;
use App\Actions\Pic\CreatePicAction;
use App\DTOs\Activity\ActivityContext;
use App\DTOs\Deal\DealData;
use App\DTOs\Doctor\DoctorData;
use App\DTOs\Note\NoteData;
use App\DTOs\Pic\PicData;
use App\Enums\Currency;
use App\Enums\DealStatus;
use App\Enums\NoteChannel;
use App\Enums\NoteSection;
use App\Enums\UserRole;
use App\Exceptions\PaymentTermLockedException;
use App\Exceptions\QuotaExceededException;
use App\Models\Deal;
use App\Models\DealAsset;
use App\Models\Item;
use App\Models\Package;
use App\Models\PaymentTerm;
use App\Models\Pic;
use App\Models\Sponsor;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Services\QuotaService;
use App\Support\ContactInfo;
use App\Support\DealPricing;
use App\Support\PaymentTermMath;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Mary\Traits\Toast;

class DealForm extends Component
{
    use Toast, WithFileUploads;

    public const TOTAL_STEPS = 4;

    /**
     * Fields owned by each wizard step (wildcards allowed). The single source
     * for both per-step validation and "which step shows this error".
     * Step 4 (Summary) holds the reason for the change.
     *
     * @var array<int, list<string>>
     */
    private const STEP_FIELDS = [
        1 => ['doctorIds', 'doctorIds.*', 'companyName', 'picId', 'picName', 'picContact', 'draftNotes', 'draftNotes.*.body', 'draftNotes.*.source', 'draftNotes.*.channel', 'noteBody', 'noteSource', 'noteChannel'],
        2 => ['currency', 'packageId', 'finalPrice', 'items', 'items.*.item_id', 'items.*.checked', 'items.*.quantity', 'items.*.custom_price', 'assets', 'assets.*'],
        3 => ['paymentTerms.*.id', 'paymentTerms.*.description', 'paymentTerms.*.due_date', 'paymentTerms.*.mode', 'paymentTerms.*.percent', 'paymentTerms.*.amount'],
        4 => ['reason', 'reasonSource', 'reasonChannel'],
    ];

    public ?Deal $deal = null;

    /** Current wizard step (1 Initiation · 2 Package & Items · 3 Payment Terms · 4 Summary). */
    #[Url(as: 'step', except: 1)]
    public int $currentStep = 1;

    /** Furthest step reached — visited steps are clickable in the stepper. */
    public int $maxVisited = 1;

    /**
     * Doctors on the deal; the first one picked is the lead initiator.
     *
     * @var list<int>
     */
    public array $doctorIds = [];

    public string $companyName = '';

    public int $picId = 0;

    public string $picName = '';

    public string $picContact = '';

    /** Display name of the existing sponsor the typed company name matches. */
    public ?string $matchedSponsor = null;

    public bool $showDoctorModal = false;

    public string $newDoctorName = '';

    public string $newDoctorPhone = '';

    public bool $showPicModal = false;

    public string $newPicName = '';

    public string $newPicPhone = '';

    public bool $showCompanyModal = false;

    public string $newCompanyName = '';

    public ?int $packageId = null;

    public string $finalPrice = '';

    /**
     * Proposal currency (IDR/USD). Every amount on the deal is in it; catalog
     * prices are taken in this currency and never converted.
     */
    public string $currency = 'IDR';

    /**
     * False while the final price follows the package + add-on total; true
     * once J4U types a different price (a flat or discounted deal — BR-02).
     */
    public bool $finalPriceManual = false;

    /** @var array<int, array{item_id: int, name: string, type: string|null, quota: int|null, default_price: string|null, is_addon: bool, checked: bool, quantity: int|null, custom_price: string}> */
    public array $items = [];

    /**
     * Each term is entered either as an amount (mode "amount") or as a share of
     * the final price (mode "percent"). Only the amount is stored; a percent
     * term's amount is derived here and follows final-price changes.
     *
     * @var array<int, array{id: int|null, description: string, due_date: string, mode: string, percent: string, amount: string}>
     */
    public array $paymentTerms = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $assets = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $assetUploads = [];

    /**
     * Notes typed on the Initiation step, saved (append-only) with the deal.
     *
     * @var array<int, array{body: string, source: string, channel: string}>
     */
    public array $draftNotes = [];

    public string $noteBody = '';

    public string $noteSource = '';

    public string $noteChannel = '';

    /** Why the deal is created/changed — required when editing, optional when creating. */
    public string $reason = '';

    /** Who the information came from, e.g. "Dr. Oriza". */
    public string $reasonSource = '';

    /** NoteChannel value, or '' when not given. */
    public string $reasonChannel = '';

    /**
     * Paid / proven terms of a finalized deal: their amount is fixed and they
     * cannot be removed (enforced again by SyncPaymentTermsAction).
     *
     * @var list<int>
     */
    #[Locked]
    public array $settledTermIds = [];

    public function mount(?Deal $deal = null): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->deal = $deal;
        $this->currentStep = max(1, min($this->currentStep, self::TOTAL_STEPS));
        $this->maxVisited = max($this->maxVisited, $this->currentStep);

        if ($deal === null) {
            $this->paymentTerms = [$this->emptyTerm()];
            $this->rebuildItems();

            return;
        }

        // Relations loaded on the public $deal are re-queried on every Livewire
        // request, so only load what later requests need; terms are read once.
        $deal->load(['sponsor', 'items', 'coDoctors']);

        $this->doctorIds = [$deal->doctor_id, ...array_values($deal->coDoctors->pluck('id')->all())];
        $deal->unsetRelation('coDoctors');
        $this->companyName = $deal->sponsor->company_name;
        $this->matchedSponsor = $deal->sponsor->company_name;
        $this->picName = $deal->sponsor->pic_name;
        $this->picContact = $deal->sponsor->pic_contact;
        $this->picId = (int) (Pic::query()
            ->where('name', $deal->sponsor->pic_name)
            ->where('phone', $deal->sponsor->pic_contact)
            ->value('id') ?? 0);
        $this->packageId = $deal->package_id;
        $this->currency = $deal->currency->value;
        $this->finalPrice = $deal->final_price;

        $terms = $deal->paymentTerms()->get();

        if ($deal->status === DealStatus::Finalized) {
            $this->settledTermIds = array_values($terms->filter(app(SyncPaymentTermsAction::class)->isSettled(...))->pluck('id')->all());
        }

        $this->paymentTerms = $terms
            ->map(fn (PaymentTerm $term): array => [
                'id' => $term->id,
                'description' => $term->description,
                'due_date' => $term->due_date->format('Y-m-d'),
                'mode' => 'amount',
                'percent' => PaymentTermMath::formatPercent(PaymentTermMath::percentOf($term->amount, $deal->final_price)),
                'amount' => $term->amount,
            ])
            ->all();

        $this->rebuildItems($deal->items->mapWithKeys(function (Item $item): array {
            $pivot = $item->getAttribute('pivot');

            return [
                $item->id => [
                    'is_addon' => (bool) $pivot->is_addon,
                    'custom_price' => $pivot->custom_price ?? '',
                    'quantity' => $pivot->quantity,
                ],
            ];
        })->all());

        // A saved price is never recalculated on open: it only follows the
        // items again if it still equals their total.
        $this->finalPriceManual = PaymentTermMath::rupiah($deal->final_price) !== $this->priceBreakdown()['total'];

        // When editing, every step is already valid — allow free navigation.
        $this->maxVisited = self::TOTAL_STEPS;
    }

    /**
     * Open the "add doctor" modal without leaving the deal wizard.
     */
    public function openDoctorModal(): void
    {
        $this->resetValidation(['newDoctorName', 'newDoctorPhone']);
        $this->newDoctorName = '';
        $this->newDoctorPhone = '';
        $this->showDoctorModal = true;
    }

    public function closeDoctorModal(): void
    {
        $this->showDoctorModal = false;
        $this->resetValidation(['newDoctorName', 'newDoctorPhone']);
    }

    /**
     * Create a non-login doctor and add it to the deal's doctors.
     */
    public function createDoctor(): void
    {
        $validated = $this->validate([
            'newDoctorName' => ['required', 'string', 'max:255'],
            'newDoctorPhone' => ['nullable', 'string', 'max:50', new PhoneNumber],
        ]);

        $doctor = app(CreateDoctorAction::class)->execute(new DoctorData(
            name: $validated['newDoctorName'],
            phone: filled($validated['newDoctorPhone']) ? ContactInfo::normalizePhone($validated['newDoctorPhone']) : null,
        ));

        $this->doctorIds[] = $doctor->id;
        $this->resetValidation('doctorIds');
        $this->showDoctorModal = false;
        $this->reset('newDoctorName', 'newDoctorPhone');
    }

    /**
     * Open the "add PIC" modal without leaving the deal wizard.
     */
    public function openPicModal(): void
    {
        $this->resetValidation(['newPicName', 'newPicPhone']);
        $this->newPicName = '';
        $this->newPicPhone = '';
        $this->showPicModal = true;
    }

    public function closePicModal(): void
    {
        $this->showPicModal = false;
        $this->resetValidation(['newPicName', 'newPicPhone']);
    }

    /**
     * Create a sponsor PIC and select it for the deal.
     */
    public function createPic(): void
    {
        $validated = $this->validate([
            'newPicName' => ['required', 'string', 'max:255'],
            'newPicPhone' => ['required', 'string', 'max:50', new PhoneNumber],
        ]);

        $pic = app(CreatePicAction::class)->execute(new PicData(
            name: $validated['newPicName'],
            phone: ContactInfo::normalizePhone($validated['newPicPhone']) ?? $validated['newPicPhone'],
        ));

        $this->picId = $pic->id;
        $this->picName = $pic->name;
        $this->picContact = $pic->phone;
        $this->showPicModal = false;
        $this->reset('newPicName', 'newPicPhone');
    }

    /**
     * Open the "add company" modal without leaving the deal wizard.
     */
    public function openCompanyModal(): void
    {
        $this->resetValidation(['newCompanyName']);
        $this->newCompanyName = '';
        $this->showCompanyModal = true;
    }

    public function closeCompanyModal(): void
    {
        $this->showCompanyModal = false;
        $this->resetValidation(['newCompanyName']);
    }

    /**
     * Set a new company name from the modal and select it in the dropdown.
     */
    public function createCompany(): void
    {
        $validated = $this->validate([
            'newCompanyName' => ['required', 'string', 'max:255'],
        ]);

        $this->companyName = trim($validated['newCompanyName']);
        $this->updatedCompanyName();
        $this->showCompanyModal = false;
        $this->reset('newCompanyName');
    }

    /**
     * Sync picName and picContact when a PIC is chosen from the dropdown.
     */
    public function updatedPicId(): void
    {
        $pic = $this->picId > 0 ? Pic::find($this->picId) : null;

        if ($pic !== null) {
            $this->picName = $pic->name;
            $this->picContact = $pic->phone;
        } else {
            $this->picName = '';
            $this->picContact = '';
        }
    }

    protected function syncSelectedPic(): void
    {
        if ($this->picId > 0 && ($pic = Pic::find($this->picId)) !== null) {
            $this->picName = $pic->name;
            $this->picContact = $pic->phone;
        }
    }

    /**
     * Validate the current step, then advance. Step 2 also requires ≥1 item.
     */
    public function nextStep(): void
    {
        if ($this->currentStep === 1) {
            $this->syncSelectedPic();
            $this->flushNoteInput();
        }

        $rules = $this->rulesForStep($this->currentStep);

        if ($rules !== []) {
            $this->validate($rules);
        }

        if ($this->currentStep === 2 && ($error = $this->itemSelectionError()) !== null) {
            $this->addError('items', $error);

            return;
        }

        $this->currentStep = min($this->currentStep + 1, self::TOTAL_STEPS);
        $this->maxVisited = max($this->maxVisited, $this->currentStep);
    }

    public function previousStep(): void
    {
        $this->currentStep = max(1, $this->currentStep - 1);
    }

    /**
     * Jump to an already-visited step (used by the stepper).
     */
    public function goToStep(int $step): void
    {
        if ($step >= 1 && $step <= $this->maxVisited) {
            $this->currentStep = $step;
        }
    }

    /**
     * Why the current item selection cannot proceed (none selected, or a
     * package/item quota is exhausted), or null when it can.
     */
    protected function itemSelectionError(): ?string
    {
        if (! collect($this->items)->contains('checked', true)) {
            return __('Select at least one item.');
        }

        return $this->quotaViolation();
    }

    /**
     * First quota problem among the chosen package / selected items, if any.
     * Quota is consumed by finalized deals only, so a full item can never be
     * added to a new deal (it could never be finalized).
     */
    protected function quotaViolation(): ?string
    {
        $quotaService = app(QuotaService::class);
        $excludeDealId = $this->deal?->id;

        // What a finalized deal already holds stays available to it.
        $held = $quotaService->held($this->deal);

        $package = $this->packageId ? Package::find($this->packageId) : null;

        if ($package?->quota !== null
            && $package->id !== $held['package']
            && $quotaService->isFull($package->quota, $quotaService->packageTakenCount($package->id, $excludeDealId))) {
            return __('Package ":name" is at full quota.', ['name' => $package->name]);
        }

        $checked = collect($this->items)->where('checked', true);

        // Limits come from the database, never from the client-held rows.
        $limits = Item::query()
            ->whereIn('id', $checked->pluck('item_id')->map(fn (mixed $id): int => (int) $id))
            ->pluck('quota', 'id');

        $takenByItem = $quotaService->itemTakenUnitsByItem($excludeDealId);

        foreach ($checked as $row) {
            $itemId = (int) $row['item_id'];
            $limit = $limits[$itemId] ?? null;
            $units = $this->rowUnits($row);

            if ($limit === null || $units <= ($held['items'][$itemId] ?? 0)) {
                continue;
            }

            if (($takenByItem[$itemId] ?? 0) + $units > $limit) {
                return __('Item ":name" is at full quota (:quota units).', [
                    'name' => $row['name'],
                    'quota' => $limit,
                ]);
            }
        }

        return null;
    }

    /**
     * Quota units a wizard row consumes: its persisted quantity, where a
     * shared inclusion (NULL) consumes nothing.
     *
     * @param  array{quantity?: int|string|null}  $row
     */
    protected function rowUnits(array $row): int
    {
        return $this->rowQuantity($row) ?? 0;
    }

    /**
     * Value persisted on the deal line: explicit NULL stays shared, a missing
     * key defaults to one unit.
     *
     * @param  array{quantity?: int|string|null}  $row
     */
    protected function rowQuantity(array $row): ?int
    {
        if (! array_key_exists('quantity', $row)) {
            return 1;
        }

        if ($row['quantity'] === null || $row['quantity'] === '') {
            return null;
        }

        return max(0, (int) $row['quantity']);
    }

    /**
     * When the typed company matches an existing sponsor (normalized name),
     * show which one it will be filed under and prefill an empty PIC.
     */
    public function updatedCompanyName(): void
    {
        $name = trim($this->companyName);

        $sponsor = $name === ''
            ? null
            : Sponsor::where('normalized_name', Sponsor::normalizeName($name))->first();

        $this->matchedSponsor = $sponsor?->company_name;

        if ($sponsor !== null) {
            $this->picName = $this->picName !== '' ? $this->picName : $sponsor->pic_name;
            $this->picContact = $this->picContact !== '' ? $this->picContact : $sponsor->pic_contact;

            if ($this->picId === 0 && $this->picName === $sponsor->pic_name && $this->picContact === $sponsor->pic_contact) {
                $this->picId = (int) (Pic::query()
                    ->where('name', $sponsor->pic_name)
                    ->where('phone', $sponsor->pic_contact)
                    ->value('id') ?? 0);
            }
        }
    }

    /**
     * Switching currency re-prices the catalog lines in the new currency's
     * proposal prices (no conversion) and lets the final price follow the
     * calculated total again: a figure typed in the old currency means nothing
     * in the new one.
     */
    public function updatedCurrency(): void
    {
        $this->currency = $this->currencyEnum()->value;

        $prices = Item::query()
            ->whereIn('id', collect($this->items)->pluck('item_id'))
            ->get()
            ->mapWithKeys(fn (Item $item): array => [$item->id => $item->priceFor($this->currency)]);

        $this->items = collect($this->items)->map(function (array $row) use ($prices): array {
            $unitPrice = $prices[$row['item_id']] ?? null;
            $row['default_price'] = $unitPrice;

            if ($row['is_addon']) {
                $units = $row['quantity'] === null ? 1 : max(1, (int) $row['quantity']);
                $row['custom_price'] = $unitPrice !== null ? $this->lineTotal($unitPrice, $units) : '';
            }

            return $row;
        })->all();

        $this->finalPriceManual = false;
        $this->syncCalculatedPrice();
    }

    protected function currencyEnum(): Currency
    {
        return Currency::fromValue($this->currency);
    }

    public function updatedPackageId(): void
    {
        // Snapshot current choices, then rebuild base/add-on flags for the new
        // package (base items become pre-checked — SRS FR-12).
        $current = collect($this->items)->mapWithKeys(fn (array $row): array => [$row['item_id'] => $row])->all();

        $this->rebuildItems();

        // Preserve the user's prior choice only for items that remain add-ons;
        // base items of the newly selected package stay pre-checked.
        $this->items = collect($this->items)->map(function (array $row) use ($current): array {
            if ($row['is_addon'] && isset($current[$row['item_id']])) {
                $row['checked'] = $current[$row['item_id']]['checked'];
                $row['custom_price'] = $current[$row['item_id']]['custom_price'];
                $row['quantity'] = $current[$row['item_id']]['quantity'];
            }

            return $row;
        })->all();

        $this->syncCalculatedPrice();
    }

    /**
     * A typed final price stops it following the package and add-on prices
     * (BR-02) — unless it matches the calculated total exactly. Percent terms
     * follow the final price; amount terms keep their figure.
     */
    public function updatedFinalPrice(): void
    {
        $this->finalPriceManual = PaymentTermMath::rupiah($this->finalPrice) !== $this->priceBreakdown()['total'];

        $this->recalculatePercentTerms();
    }

    /**
     * Go back to the calculated price (package + add-ons) and follow it again.
     */
    public function useCalculatedPrice(): void
    {
        $this->finalPriceManual = false;
        $this->syncCalculatedPrice();
        $this->resetErrorBag('finalPrice');
    }

    /**
     * Package default price + checked add-on prices, itemised for the form.
     *
     * @return array{package: int, addons: list<array{name: string, quantity: int|null, price: int|null}>, total: int}
     */
    protected function priceBreakdown(): array
    {
        $packagePrice = $this->packageId ? Package::find($this->packageId)?->priceFor($this->currency) : null;

        return DealPricing::breakdown($packagePrice, $this->items);
    }

    /**
     * While the final price is not typed by hand, keep it at the calculated total.
     */
    protected function syncCalculatedPrice(): void
    {
        if ($this->finalPriceManual) {
            return;
        }

        $total = $this->priceBreakdown()['total'];

        // Nothing priced yet: leave it empty so "required" asks for a price.
        $this->finalPrice = $total > 0 ? (string) $total : '';
        $this->recalculatePercentTerms();
    }

    /**
     * Keep a term's amount and percentage consistent with its input mode.
     */
    public function updatedPaymentTerms(mixed $value, ?string $key = null): void
    {
        // The whole list or a whole row was replaced: bring every row to full shape.
        if ($key === null || ! str_contains($key, '.')) {
            $this->paymentTerms = array_values(array_map($this->normalizeTerm(...), $this->paymentTerms));
            $this->recalculatePercentTerms();

            return;
        }

        if (substr_count($key, '.') !== 1) {
            return;
        }

        [$index, $field] = explode('.', $key, 2);
        $index = (int) $index;

        if (! isset($this->paymentTerms[$index])) {
            return;
        }

        if ($field === 'percent') {
            // "33,33" (Indonesian decimal comma) means 33.33.
            $this->paymentTerms[$index]['percent'] = str_replace(',', '.', trim((string) $this->paymentTerms[$index]['percent']));
        }

        $term = $this->paymentTerms[$index];
        $isPercent = $term['mode'] === 'percent';

        if ($field === 'percent' && $isPercent) {
            $this->paymentTerms[$index]['amount'] = $this->percentAmount((string) $term['percent']);
        } elseif ($field === 'amount' || $field === 'mode') {
            // Switching mode keeps the money: the percentage is read from the current amount.
            $this->paymentTerms[$index]['percent'] = $this->percentLabel($term['amount']);
        }
    }

    /**
     * Set a term to whatever is still unallocated of the final price.
     */
    public function fillRemaining(int $index): void
    {
        if (! isset($this->paymentTerms[$index]) || $this->isSettledTerm($this->paymentTerms[$index])) {
            return;
        }

        $others = collect($this->paymentTerms)->except([$index]);
        $remaining = PaymentTermMath::summary($this->finalPrice, $others)['remaining'];

        $this->setTermAmount($index, max(0, $remaining));
    }

    /**
     * Divide the final price evenly over the current terms (exact to the
     * rupiah). Paid terms keep their amount; the rest is split over the others.
     */
    public function splitEvenly(): void
    {
        if ($this->paymentTerms === []) {
            $this->paymentTerms = [$this->emptyTerm()];
        }

        $settled = array_filter($this->paymentTerms, $this->isSettledTerm(...));
        $open = array_keys(array_diff_key($this->paymentTerms, $settled));
        $remaining = max(0, PaymentTermMath::summary($this->finalPrice, $settled)['remaining']);

        foreach (PaymentTermMath::splitEvenly($remaining, count($open)) as $position => $amount) {
            $this->setTermAmount($open[$position], $amount);
        }
    }

    /**
     * @param  array<string, mixed>  $term
     */
    protected function isSettledTerm(array $term): bool
    {
        return in_array($term['id'] ?? null, $this->settledTermIds, true);
    }

    protected function setTermAmount(int $index, int $amount): void
    {
        $term = $this->paymentTerms[$index];
        $term['mode'] = 'amount';
        $term['amount'] = (string) $amount;
        $term['percent'] = $this->percentLabel($amount);
        $this->paymentTerms[$index] = $term;

        $this->resetErrorBag(["paymentTerms.{$index}.amount", "paymentTerms.{$index}.percent"]);
    }

    protected function recalculatePercentTerms(): void
    {
        foreach ($this->paymentTerms as $index => $term) {
            if ($term['mode'] === 'percent') {
                $term['amount'] = $this->percentAmount($term['percent']);
            } else {
                $term['percent'] = $this->percentLabel($term['amount']);
            }

            $this->paymentTerms[$index] = $term;
        }
    }

    /** Amount for a typed percentage; empty while the percentage is not a number yet. */
    protected function percentAmount(string $percent): string
    {
        return is_numeric($percent) ? (string) PaymentTermMath::amountFromPercent($this->finalPrice, $percent) : '';
    }

    /** An amount's share of the final price ("30", "33.33"; empty without a final price). */
    protected function percentLabel(string|int|null $amount): string
    {
        return PaymentTermMath::formatPercent(PaymentTermMath::percentOf($amount, $this->finalPrice));
    }

    /**
     * Keep an add-on line price in step with its quantity (unit rate × units),
     * and the final price in step with the items while it is not typed by hand.
     */
    public function updatedItems(mixed $value, ?string $key = null): void
    {
        $this->syncAddonLinePrice($value, $key);

        // A checked/unchecked item or a new add-on price moves the calculated total.
        $this->syncCalculatedPrice();
    }

    protected function syncAddonLinePrice(mixed $value, ?string $key): void
    {
        if ($key === null || ! str_contains($key, '.')) {
            return;
        }

        [$index, $field] = explode('.', $key, 2);
        $index = (int) $index;
        $row = $this->items[$index] ?? null;

        if ($row === null || ! $row['is_addon'] || ($row['default_price'] ?? null) === null) {
            return;
        }

        if ($field === 'quantity' && $row['checked']) {
            $units = $value === null || $value === '' ? 1 : max(0, (int) $value);
            $this->items[$index]['custom_price'] = $this->lineTotal($row['default_price'], $units);
        }

        if ($field === 'checked' && $value && $row['custom_price'] === '') {
            $units = $row['quantity'] === null ? 1 : max(1, (int) $row['quantity']);
            $this->items[$index]['custom_price'] = $this->lineTotal($row['default_price'], $units);
        }
    }

    /**
     * Add-on line price: rate-card unit price × units — whole rupiah for IDR,
     * cents kept for USD.
     */
    protected function lineTotal(string $unitPrice, int $units): string
    {
        $total = (float) $unitPrice * $units;

        return $this->currencyEnum() === Currency::USD
            ? rtrim(rtrim(number_format(round($total, 2), 2, '.', ''), '0'), '.')
            : (string) (int) round($total);
    }

    public function addPaymentTerm(): void
    {
        $this->paymentTerms[] = $this->emptyTerm();
    }

    public function removePaymentTerm(int $index): void
    {
        if ($this->isSettledTerm($this->paymentTerms[$index] ?? [])) {
            return;
        }

        unset($this->paymentTerms[$index]);
        $this->paymentTerms = array_values($this->paymentTerms);
    }

    public function updatedAssetUploads(): void
    {
        foreach ($this->assetUploads as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                $this->assets[] = $file;
            }
        }

        $this->assetUploads = [];
    }

    public function removeAsset(int $index): void
    {
        unset($this->assets[$index]);
        $this->assets = array_values($this->assets);
    }

    /**
     * Queue a note on the Initiation step; it is stored when the deal is saved.
     */
    public function addDraftNote(): void
    {
        $this->validate([
            'noteBody' => ['required', 'string', 'max:5000'],
            'noteSource' => ['nullable', 'string', 'max:255'],
            'noteChannel' => ['nullable', Rule::enum(NoteChannel::class)],
        ]);

        $this->draftNotes[] = [
            'body' => trim($this->noteBody),
            'source' => trim($this->noteSource),
            'channel' => $this->noteChannel,
        ];

        $this->reset(['noteBody', 'noteSource', 'noteChannel']);
    }

    /**
     * A note typed but not yet added is kept rather than silently dropped.
     */
    protected function flushNoteInput(): void
    {
        if (trim($this->noteBody) !== '') {
            $this->addDraftNote();
        }
    }

    public function removeDraftNote(int $index): void
    {
        unset($this->draftNotes[$index]);
        $this->draftNotes = array_values($this->draftNotes);
    }

    public function save(): void
    {
        $this->syncSelectedPic();

        try {
            $this->flushNoteInput();
        } catch (ValidationException $e) {
            $this->currentStep = 1;

            throw $e;
        }

        try {
            $validated = $this->validate();
        } catch (ValidationException $e) {
            // All steps share one form, but only the current one is visible:
            // jump to the first step that has an error so it can be seen.
            $this->showFirstErrorStep(array_keys($e->errors()));

            throw $e;
        }

        if (($error = $this->itemSelectionError()) !== null) {
            $this->addError('items', $error);
            $this->showFirstErrorStep(['items']);

            return;
        }

        $items = collect($this->items)
            ->filter(fn (array $row): bool => $row['checked'])
            ->values()
            ->map(fn (array $row): array => [
                'item_id' => (int) $row['item_id'],
                'is_addon' => (bool) $row['is_addon'],
                'custom_price' => $row['custom_price'] !== '' ? (string) $row['custom_price'] : null,
                'quantity' => $this->rowQuantity($row),
            ])
            ->all();

        $doctorIds = array_map(intval(...), array_values($validated['doctorIds']));

        $data = new DealData(
            doctorId: $doctorIds[0],
            companyName: $validated['companyName'],
            picName: $validated['picName'],
            // Validated as a phone or an email, so it always normalizes.
            picContact: ContactInfo::normalizeContact($validated['picContact']) ?? $validated['picContact'],
            packageId: $validated['packageId'],
            finalPrice: $validated['finalPrice'],
            items: $items,
            // Mode and percentage are input aids; only the amount is stored.
            paymentTerms: array_map(fn (array $term): array => [
                'id' => $term['id'],
                'description' => $term['description'],
                'due_date' => $term['due_date'],
                'amount' => $term['amount'],
            ], array_values($this->paymentTerms)),
            currency: $this->currencyEnum(),
            coDoctorIds: array_slice($doctorIds, 1),
        );

        try {
            $deal = $this->deal
                ? app(UpdateDealAction::class)->execute($this->deal, $data, ActivityContext::fromInput($this->reason, $this->reasonSource, $this->reasonChannel))
                : app(CreateDealAction::class)->execute($data, ActivityContext::optional($this->reason, $this->reasonSource, $this->reasonChannel));
        } catch (QuotaExceededException $e) {
            $this->currentStep = 2;
            $this->addError('items', $e->getMessage());
            $this->error($e->getMessage());

            return;
        } catch (PaymentTermLockedException $e) {
            $this->currentStep = 3;
            $this->addError('paymentTerms', $e->getMessage());
            $this->error($e->getMessage());

            return;
        }

        $uploaderId = auth()->id() !== null ? (int) auth()->id() : null;

        foreach ($this->assets as $file) {
            app(StoreDealAssetAction::class)->execute($deal, $file, $uploaderId, null, ActivityContext::optional($this->reason, $this->reasonSource, $this->reasonChannel));
        }

        foreach ($this->draftNotes as $note) {
            app(AddNoteAction::class)->execute(
                $deal,
                NoteData::fromInput($note['body'], NoteSection::General->value, $note['source'], $note['channel']),
            );
        }

        $message = $this->deal
            ? __('Deal :number updated.', ['number' => $deal->deal_number])
            : __('Deal :number created.', ['number' => $deal->deal_number]);

        session()->flash('deal_saved', $message);

        $this->success(
            $message,
            redirectTo: route('deals.show', $deal),
        );
    }

    /**
     * Wizard step that holds a given validation key (e.g. "items.3.quantity").
     */
    protected function stepForErrorKey(string $key): int
    {
        foreach (self::STEP_FIELDS as $step => $fields) {
            if (Str::is($fields, $key)) {
                return $step;
            }
        }

        return 2; // safest default: the busiest step
    }

    /**
     * Move to the earliest step that has one of the given error keys, and
     * tell the user, since errors on other steps would otherwise stay hidden.
     *
     * @param  list<string>  $keys
     */
    protected function showFirstErrorStep(array $keys): void
    {
        if ($keys === []) {
            return;
        }

        $step = min(array_map(fn (string $key): int => $this->stepForErrorKey($key), $keys));

        if ($step !== $this->currentStep) {
            $this->currentStep = $step;
            $this->warning(__('Please fix the highlighted fields on this step.'));
        }
    }

    public function render(): View
    {
        $quotaService = app(QuotaService::class);

        // Units taken (finalized) keyed by item / package id, excluding this
        // deal — two grouped queries instead of one query per row.
        $takenByItem = $quotaService->itemTakenUnitsByItem($this->deal?->id);

        $itemsTaken = collect($this->items)
            ->filter(fn (array $row): bool => ($row['quota'] ?? null) !== null)
            ->mapWithKeys(fn (array $row): array => [
                $row['item_id'] => $takenByItem[(int) $row['item_id']] ?? 0,
            ])
            ->all();

        // The view only needs each tier's name, price and quota.
        $packages = Package::orderBy('name')->get();

        $takenByPackage = $quotaService->packageTakenCountsByPackage($this->deal?->id);

        $packagesTaken = $packages
            ->filter(fn (Package $p): bool => $p->quota !== null)
            ->mapWithKeys(fn (Package $p): array => [$p->id => $takenByPackage[$p->id] ?? 0])
            ->all();

        $sponsorNames = $this->currentStep === 1
            ? Sponsor::orderBy('company_name')->pluck('company_name')
            : collect();

        if ($this->currentStep === 1 && $this->companyName !== '' && ! $sponsorNames->contains($this->companyName)) {
            $sponsorNames = $sponsorNames->push($this->companyName)->sort()->values();
        }

        return view('livewire.deal-form', [
            'packages' => $packages,
            'doctors' => User::where('role', UserRole::Doctor->value)->orderBy('name')->get(),
            'pics' => Pic::orderBy('name')->get()->map(fn (Pic $pic): array => [
                'id' => $pic->id,
                'name' => $pic->name.' — '.ContactInfo::display($pic->phone),
            ]),
            'sponsorOptions' => $sponsorNames->map(fn (string $name): array => [
                'id' => $name,
                'name' => $name,
            ])->values(),
            'itemsTaken' => $itemsTaken,
            'packagesTaken' => $packagesTaken,
            'priceBreakdown' => $this->priceBreakdown(),
            'existingNotes' => $this->deal?->notes()->with('user')->latest('id')->get() ?? collect(),
            'noteChannels' => NoteChannel::options(),
        ]);
    }

    /**
     * @param  array<int, array{is_addon: bool, custom_price: string, quantity: int|null}>|null  $dealItemMap
     */
    protected function rebuildItems(?array $dealItemMap = null): void
    {
        $packageItems = [];

        if ($this->packageId) {
            $packageItems = Package::with('items')->findOrFail($this->packageId)
                ->items
                ->mapWithKeys(fn (Item $item): array => [
                    $item->id => $item->getAttribute('pivot')->quantity,
                ])
                ->all();
        }

        $this->items = Item::orderBy('name')->get()
            ->map(function (Item $item) use ($packageItems, $dealItemMap): array {
                $unitPrice = $item->priceFor($this->currency);

                $inDeal = $dealItemMap !== null && array_key_exists($item->id, $dealItemMap);
                $inPackage = array_key_exists($item->id, $packageItems);

                $isAddon = $inDeal
                    ? $dealItemMap[$item->id]['is_addon']
                    : ! $inPackage;

                $quantity = $inDeal
                    ? $dealItemMap[$item->id]['quantity']
                    : ($inPackage ? $packageItems[$item->id] : 1);

                $quantity = $quantity === null ? null : (int) $quantity;

                return [
                    'item_id' => $item->id,
                    'name' => $item->name,
                    'type' => $item->type,
                    'quota' => $item->quota,
                    'default_price' => $unitPrice,
                    'is_addon' => $isAddon,
                    // A saved deal opens with exactly its own items: one added to the
                    // master package since must not slip in.
                    'checked' => $dealItemMap !== null ? $inDeal : ! $isAddon,
                    'quantity' => $quantity,
                    'custom_price' => match (true) {
                        $inDeal => $dealItemMap[$item->id]['custom_price'],
                        $isAddon && $unitPrice !== null => $this->lineTotal($unitPrice, $quantity ?? 1),
                        default => '',
                    },
                ];
            })
            ->all();
    }

    /**
     * A term row as sent by the browser or a test, completed with defaults.
     *
     * @param  array<string, mixed>  $term
     * @return array{id: int|null, description: string, due_date: string, mode: string, percent: string, amount: string}
     */
    protected function normalizeTerm(array $term): array
    {
        $empty = $this->emptyTerm();
        $id = $term['id'] ?? null;

        return [
            'id' => is_numeric($id) ? (int) $id : null,
            'description' => is_string($term['description'] ?? null) ? $term['description'] : $empty['description'],
            'due_date' => is_string($term['due_date'] ?? null) ? $term['due_date'] : $empty['due_date'],
            'mode' => ($term['mode'] ?? null) === 'percent' ? 'percent' : 'amount',
            'percent' => is_scalar($term['percent'] ?? null) ? (string) $term['percent'] : $empty['percent'],
            'amount' => is_scalar($term['amount'] ?? null) ? (string) $term['amount'] : $empty['amount'],
        ];
    }

    /**
     * @return array{id: int|null, description: string, due_date: string, mode: string, percent: string, amount: string}
     */
    protected function emptyTerm(): array
    {
        return ['id' => null, 'description' => '', 'due_date' => '', 'mode' => 'amount', 'percent' => '', 'amount' => ''];
    }

    /**
     * The subset of rules validated when advancing from a given step.
     *
     * @return array<string, list<string|Exists|PhoneNumber>>
     */
    protected function rulesForStep(int $step): array
    {
        return Arr::only($this->rules(), self::STEP_FIELDS[$step] ?? []);
    }

    /**
     * @return array<string, list<string|Exists|PhoneNumber>>
     */
    protected function rules(): array
    {
        return [
            'doctorIds' => ['required', 'array', 'min:1'],
            'doctorIds.*' => ['integer', 'distinct', Rule::exists('users', 'id')->where('role', UserRole::Doctor->value)],
            'companyName' => ['required', 'string', 'max:255'],
            'picId' => $this->picId === 0 && $this->picName !== ''
                ? ['nullable', 'integer']
                : ['required', 'integer', Rule::exists('pics', 'id')],
            'picName' => ['required', 'string', 'max:255'],
            'picContact' => ['required', 'string', 'max:255', PhoneNumber::orEmail()],
            'packageId' => ['nullable', 'integer', Rule::exists('packages', 'id')],
            'currency' => ['required', Rule::enum(Currency::class)],
            'finalPrice' => ['required', 'numeric', 'min:0'],
            'items.*.item_id' => ['required', 'integer', Rule::exists('items', 'id')],
            'items.*.checked' => ['boolean'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.custom_price' => ['nullable', 'numeric', 'min:0'],
            'assets' => ['array'],
            'assets.*' => DealAsset::uploadRules(),
            'paymentTerms.*.id' => ['nullable', 'integer'],
            'paymentTerms.*.description' => ['required', 'string', 'max:255'],
            'paymentTerms.*.due_date' => ['required', 'date'],
            'paymentTerms.*.mode' => ['nullable', Rule::in(['amount', 'percent'])],
            // Only a typed percentage is validated; an amount term's derived share may exceed 100 (BR-03).
            'paymentTerms.*.percent' => ['exclude_unless:paymentTerms.*.mode,percent', 'required', 'numeric', 'min:0', 'max:100'],
            'paymentTerms.*.amount' => ['required', 'numeric', 'min:0'],
            // Every change to an existing deal must say why; a new deal may.
            'reason' => [$this->deal ? 'required' : 'nullable', 'string', 'max:2000'],
            'draftNotes' => ['array'],
            'draftNotes.*.body' => ['required', 'string', 'max:5000'],
            'draftNotes.*.source' => ['nullable', 'string', 'max:255'],
            'draftNotes.*.channel' => ['nullable', Rule::enum(NoteChannel::class)],
            'reasonSource' => ['nullable', 'string', 'max:255'],
            'reasonChannel' => ['nullable', Rule::enum(NoteChannel::class)],
        ];
    }
}
