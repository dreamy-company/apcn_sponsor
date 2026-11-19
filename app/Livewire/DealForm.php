<?php

namespace App\Livewire;

use App\Actions\Deal\CreateDealAction;
use App\Actions\Deal\StoreDealAssetAction;
use App\Actions\Deal\UpdateDealAction;
use App\Actions\Doctor\CreateDoctorAction;
use App\DTOs\Deal\DealData;
use App\DTOs\Doctor\DoctorData;
use App\Enums\DealStatus;
use App\Enums\UserRole;
use App\Exceptions\DealNotEditableException;
use App\Models\Deal;
use App\Models\DealAsset;
use App\Models\Item;
use App\Models\Package;
use App\Models\PaymentTerm;
use App\Models\Sponsor;
use App\Models\User;
use App\Services\QuotaService;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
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
     * Step 4 (Summary) has no fields of its own.
     *
     * @var array<int, list<string>>
     */
    private const STEP_FIELDS = [
        1 => ['doctorId', 'companyName', 'picName', 'picContact'],
        2 => ['packageId', 'finalPrice', 'items', 'items.*.item_id', 'items.*.checked', 'items.*.quantity', 'items.*.custom_price', 'assets', 'assets.*'],
        3 => ['paymentTerms.*.id', 'paymentTerms.*.description', 'paymentTerms.*.due_date', 'paymentTerms.*.amount'],
    ];

    public ?Deal $deal = null;

    /** Current wizard step (1 Initiation · 2 Package & Items · 3 Payment Terms · 4 Summary). */
    public int $currentStep = 1;

    /** Furthest step reached — visited steps are clickable in the stepper. */
    public int $maxVisited = 1;

    public int $doctorId = 0;

    public string $companyName = '';

    public string $picName = '';

    public string $picContact = '';

    /** Display name of the existing sponsor the typed company name matches. */
    public ?string $matchedSponsor = null;

    public bool $showDoctorModal = false;

    public string $newDoctorName = '';

    public string $newDoctorPhone = '';

    public ?int $packageId = null;

    public string $finalPrice = '';

    /** @var array<int, array{item_id: int, name: string, type: string|null, quota: int|null, default_price: string|null, is_addon: bool, checked: bool, quantity: int|null, custom_price: string}> */
    public array $items = [];

    /** @var array<int, array{id: int|null, description: string, due_date: string, amount: string}> */
    public array $paymentTerms = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $assets = [];

    public function mount(?Deal $deal = null): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        // BR-05: only drafts are editable; finalized deals are read-only.
        abort_if($deal !== null && $deal->status !== DealStatus::Draft, 403);

        $this->deal = $deal;

        if ($deal === null) {
            $this->paymentTerms = [$this->emptyTerm()];
            $this->rebuildItems();

            return;
        }

        // Relations loaded on the public $deal are re-queried on every Livewire
        // request, so only load what later requests need; terms are read once.
        $deal->load(['sponsor', 'items']);

        $this->doctorId = $deal->doctor_id;
        $this->companyName = $deal->sponsor->company_name;
        $this->matchedSponsor = $deal->sponsor->company_name;
        $this->picName = $deal->sponsor->pic_name;
        $this->picContact = $deal->sponsor->pic_contact;
        $this->packageId = $deal->package_id;
        $this->finalPrice = $deal->final_price;

        $this->paymentTerms = $deal->paymentTerms()->get()
            ->map(fn (PaymentTerm $term): array => [
                'id' => $term->id,
                'description' => $term->description,
                'due_date' => $term->due_date->format('Y-m-d'),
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
     * Create a non-login doctor and select it as the deal initiator.
     */
    public function createDoctor(): void
    {
        $validated = $this->validate([
            'newDoctorName' => ['required', 'string', 'max:255'],
            'newDoctorPhone' => ['nullable', 'string', 'max:50'],
        ]);

        $doctor = app(CreateDoctorAction::class)->execute(new DoctorData(
            name: $validated['newDoctorName'],
            phone: filled($validated['newDoctorPhone']) ? $validated['newDoctorPhone'] : null,
        ));

        $this->doctorId = $doctor->id;
        $this->showDoctorModal = false;
        $this->reset('newDoctorName', 'newDoctorPhone');
    }

    /**
     * Validate the current step, then advance. Step 2 also requires ≥1 item.
     */
    public function nextStep(): void
    {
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

        $package = $this->packageId ? Package::find($this->packageId) : null;

        if ($package?->quota !== null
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

            if ($limit === null || $units === 0) {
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
        }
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

        if ($this->packageId) {
            $package = Package::find($this->packageId);
            $this->finalPrice = (string) ($package->default_price ?? $this->finalPrice);
        }
    }

    /**
     * Keep an add-on line price in step with its quantity (unit rate × units).
     */
    public function updatedItems(mixed $value, ?string $key = null): void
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
     * Add-on line price: rate-card unit price × units, rounded to whole IDR.
     */
    protected function lineTotal(string $unitPrice, int $units): string
    {
        return (string) (int) round((float) $unitPrice * $units);
    }

    public function addPaymentTerm(): void
    {
        $this->paymentTerms[] = $this->emptyTerm();
    }

    public function removePaymentTerm(int $index): void
    {
        unset($this->paymentTerms[$index]);
        $this->paymentTerms = array_values($this->paymentTerms);
    }

    public function save(): void
    {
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

        $data = new DealData(
            doctorId: (int) $validated['doctorId'],
            companyName: $validated['companyName'],
            picName: $validated['picName'],
            picContact: $validated['picContact'],
            packageId: $validated['packageId'],
            finalPrice: $validated['finalPrice'],
            items: $items,
            paymentTerms: array_values($this->paymentTerms),
        );

        try {
            $deal = $this->deal
                ? app(UpdateDealAction::class)->execute($this->deal, $data)
                : app(CreateDealAction::class)->execute($data);
        } catch (DealNotEditableException $e) {
            // Finalized in another tab while this form was open: it concerns
            // the whole deal, so say it on screen whatever step is open.
            $this->addError('items', $e->getMessage());
            $this->error($e->getMessage());

            return;
        }

        $uploaderId = auth()->id() !== null ? (int) auth()->id() : null;

        foreach ($this->assets as $file) {
            app(StoreDealAssetAction::class)->execute($deal, $file, $uploaderId);
        }

        $this->success(
            $this->deal ? __('Deal updated.') : __('Deal created.'),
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

        return view('livewire.deal-form', [
            'packages' => $packages,
            'doctors' => User::where('role', UserRole::Doctor->value)->orderBy('name')->get(),
            'sponsorNames' => $this->currentStep === 1
                ? Sponsor::orderBy('company_name')->pluck('company_name')
                : collect(),
            'itemsTaken' => $itemsTaken,
            'packagesTaken' => $packagesTaken,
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
                    'default_price' => $item->default_price !== null ? (string) $item->default_price : null,
                    'is_addon' => $isAddon,
                    'checked' => $inDeal || ! $isAddon,
                    'quantity' => $quantity,
                    'custom_price' => match (true) {
                        $inDeal => $dealItemMap[$item->id]['custom_price'],
                        $isAddon && $item->default_price !== null => $this->lineTotal((string) $item->default_price, $quantity ?? 1),
                        default => '',
                    },
                ];
            })
            ->all();
    }

    /**
     * @return array{id: int|null, description: string, due_date: string, amount: string}
     */
    protected function emptyTerm(): array
    {
        return ['id' => null, 'description' => '', 'due_date' => '', 'amount' => ''];
    }

    /**
     * The subset of rules validated when advancing from a given step.
     *
     * @return array<string, list<string|Exists>>
     */
    protected function rulesForStep(int $step): array
    {
        return Arr::only($this->rules(), self::STEP_FIELDS[$step] ?? []);
    }

    /**
     * @return array<string, list<string|Exists>>
     */
    protected function rules(): array
    {
        return [
            'doctorId' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Doctor->value)],
            'companyName' => ['required', 'string', 'max:255'],
            'picName' => ['required', 'string', 'max:255'],
            'picContact' => ['required', 'string', 'max:255'],
            'packageId' => ['nullable', 'integer', Rule::exists('packages', 'id')],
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
            'paymentTerms.*.amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
