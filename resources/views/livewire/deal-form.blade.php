<section class="w-full" x-data="{ showSaveConfirm: false }">
    @php
        $isFinalized = $deal?->status === \App\Enums\DealStatus::Finalized;
        $steps = [
            1 => ['label' => __('Initiation'), 'desc' => __('Doctor & sponsor')],
            2 => ['label' => __('Package & Items'), 'desc' => __('Scope & price')],
            3 => ['label' => __('Payment Terms'), 'desc' => __('Milestones')],
            4 => ['label' => __('Summary'), 'desc' => __('Review & save')],
        ];
        $checkedItems = collect($items)->where('checked', true);
        $selectedDoctors = collect($doctorIds)->map(fn ($id) => $doctors->firstWhere('id', (int) $id)?->name)->filter()->implode(' · ');
        $selectedPackage = $packages->firstWhere('id', $packageId);
        $termSummary = \App\Support\PaymentTermMath::summary($finalPrice, $paymentTerms);
        $termsTotal = $termSummary['total'];
        $currencyEnum = \App\Enums\Currency::fromValue($currency);
        // Every amount on this form is in the deal's proposal currency.
        $rupiah = fn (int|float|string|null $amount): string => $currencyEnum->format($amount);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">
                    {{ $deal ? __('Edit Deal') : __('New Deal') }}
                </h1>
                <p class="mt-1 text-base-content/60">
                    @if ($deal)
                        {{ __('Customizing deal ') }}<span class="font-semibold">{{ $deal->deal_number }}</span>
                    @else
                        {{ __('Register a sponsorship deal negotiated with a doctor.') }}
                    @endif
                </p>
            </div>
            <x-button :label="__('Back to deals')" icon="o-arrow-left" :link="route('deals.index')" class="btn-ghost" />
        </div>

        @if ($isFinalized)
            <div role="alert" class="alert alert-warning alert-soft" data-test="finalized-edit-notice">
                <x-icon name="o-exclamation-triangle" class="size-5 shrink-0" />
                <span>{{ __('This deal is already final. It stays final after saving, and every change is logged with its reason.') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[260px_minmax(0,1fr)]">
            {{-- Left: vertical stepper on desktop, 2-col compact grid below xl --}}
            <x-card class="h-fit min-w-0 xl:sticky xl:top-24">
                <ul class="grid grid-cols-2 gap-1.5 lg:grid-cols-4 xl:block xl:space-y-1">
                    @foreach ($steps as $n => $step)
                        <li>
                            <button type="button"
                                    wire:click="goToStep({{ $n }})"
                                    @disabled($n > $maxVisited)
                                    @class([
                                        'flex h-full w-full items-center gap-2 rounded-box border-s-2 px-2 py-2 text-start transition sm:gap-3 sm:px-3 sm:py-2.5',
                                        'border-primary bg-primary-soft' => $n === $currentStep,
                                        'border-transparent hover:bg-base-200' => $n !== $currentStep,
                                        'cursor-not-allowed opacity-40' => $n > $maxVisited,
                                    ])>
                                <span @class([
                                    'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                    'bg-primary text-primary-content' => $n <= $currentStep,
                                    'bg-base-300 text-base-content/60' => $n > $currentStep,
                                ])>
                                    @if ($n < $currentStep)
                                        <x-icon name="o-check" class="size-4" />
                                    @else
                                        {{ $n }}
                                    @endif
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-bold {{ $n === $currentStep ? 'text-primary' : '' }}">{{ $step['label'] }}</span>
                                    <span class="hidden text-xs text-base-content/50 sm:block">{{ $step['desc'] }}</span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            {{-- Right: current step --}}
            <x-card class="min-w-0">
                <form wire:submit="save" novalidate>
                    {{-- STEP 1 · Initiation --}}
                    <div @class(['hidden' => $currentStep !== 1])>
                        <h2 class="text-lg font-extrabold">{{ __('Initiation') }}</h2>
                        <p class="mt-1 text-sm text-base-content/60">{{ __('Who initiated the deal and which sponsor is it with.') }}</p>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                {{-- Re-keyed when a doctor is added: the component reads its options once. --}}
                                <div wire:key="doctor-picker-{{ $doctors->count() }}">
                                    <x-choices-offline
                                        :label="__('Doctor (Initiator)')"
                                        wire:model="doctorIds"
                                        required
                                        searchable
                                        :options="$doctors->map->only(['id', 'name'])->values()"
                                        :placeholder="__('Select doctor...')"
                                        :no-result-text="__('No doctors found.')"
                                        :hint="__('You can pick more than one. The first is the lead initiator.')"
                                    />
                                </div>
                                @error('doctorIds.*') <div class="mt-1 text-xs text-error">{{ $message }}</div> @enderror
                                <x-button
                                    type="button"
                                    icon="o-plus"
                                    :label="__('Add new doctor')"
                                    class="btn-outline btn-sm mt-2"
                                    wire:click="openDoctorModal"
                                />
                            </div>
                            <div>
                                <x-select
                                    :label="__('Company Name')"
                                    wire:model.live="companyName"
                                    required
                                    :options="$sponsorOptions"
                                    option-value="id"
                                    option-label="name"
                                    :placeholder="__('Select company...')"
                                    :hint="$matchedSponsor !== null
                                        ? __('Existing sponsor: :name — this deal will be filed under it.', ['name' => $matchedSponsor])
                                        : null"
                                />
                                <x-button
                                    type="button"
                                    icon="o-plus"
                                    :label="__('Add new company')"
                                    class="btn-outline btn-sm mt-2"
                                    wire:click="openCompanyModal"
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <x-select
                                    :label="__('PIC (Sponsor Contact)')"
                                    wire:model.live="picId"
                                    required
                                    :options="$pics"
                                    option-value="id"
                                    option-label="name"
                                    :placeholder="__('Select PIC...')"
                                />
                                <x-button
                                    type="button"
                                    icon="o-plus"
                                    :label="__('Add new PIC')"
                                    class="btn-outline btn-sm mt-2"
                                    wire:click="openPicModal"
                                />
                            </div>
                        </div>

                        {{-- Notes: information from the doctors / sponsor, saved with the deal --}}
                        <div class="mt-6 rounded-box border border-base-300 bg-base-200/40 p-4">
                            <div class="flex items-center gap-2">
                                <x-icon name="o-chat-bubble-left-ellipsis" class="size-4 text-base-content/50" />
                                <span class="font-semibold">{{ __('Notes') }}</span>
                                @if ($existingNotes->count() + count($draftNotes) > 0)
                                    <span class="badge badge-soft badge-ghost badge-sm">{{ $existingNotes->count() + count($draftNotes) }}</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-base-content/60">
                                {{ __('e.g. Dokter A gave the sponsor, Dokter B supports another sponsor. New notes are saved with the deal and cannot be edited afterwards.') }}
                            </p>

                            @if ($existingNotes->isNotEmpty() || $draftNotes !== [])
                                <ul class="mt-3 space-y-3">
                                    @foreach ($draftNotes as $i => $note)
                                        <li wire:key="draft-note-{{ $i }}" class="flex items-start gap-2 text-sm">
                                            <div class="min-w-0 flex-1">
                                                <p class="whitespace-pre-line break-words">{{ $note['body'] }}</p>
                                                <p class="mt-0.5 text-xs text-base-content/50">
                                                    <span class="badge badge-soft badge-warning badge-xs">{{ __('Not saved yet') }}</span>
                                                    @if ($source = \App\Models\Note::describeSource($note['source'], \App\Enums\NoteChannel::tryFrom($note['channel'])))
                                                        · {{ $source }}
                                                    @endif
                                                </p>
                                            </div>
                                            <x-button icon="o-x-mark" type="button" wire:click="removeDraftNote({{ $i }})" class="btn-ghost btn-xs btn-square" :aria-label="__('Remove')" />
                                        </li>
                                    @endforeach
                                    @foreach ($existingNotes as $note)
                                        <li wire:key="note-{{ $note->id }}" class="text-sm">
                                            <p class="whitespace-pre-line break-words">{{ $note->body }}</p>
                                            <p class="mt-0.5 text-xs text-base-content/50">
                                                <span class="badge badge-soft badge-ghost badge-xs">{{ __($note->section->label()) }}</span>
                                                {{ $note->user?->name ?? __('System') }} · {{ \App\Support\BusinessTime::format($note->created_at) }}
                                                @if ($source = $note->sourceLabel())
                                                    · {{ $source }}
                                                @endif
                                            </p>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="mt-3 space-y-3">
                                <x-textarea wire:model="noteBody" :placeholder="__('Write a note...')" rows="2" />
                                <div class="grid gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-start">
                                    <x-input wire:model="noteSource" :placeholder="__('Source (who said it), e.g. Dr. Oriza')" />
                                    <x-select wire:model="noteChannel" :options="$noteChannels" option-value="id" option-label="name" :placeholder="__('Channel')" />
                                    <x-button :label="__('Add note')" icon="o-plus" type="button" wire:click="addDraftNote" spinner="addDraftNote" class="btn-outline btn-sm sm:mt-1" />
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- STEP 2 · Package & Items --}}
                    <div @class(['hidden' => $currentStep !== 2])>
                        <h2 class="text-lg font-extrabold">{{ __('Package & Items') }}</h2>
                        <p class="mt-1 text-sm text-base-content/60">{{ __('Pick a base tier, adjust items, and set the agreed price.') }}</p>

                        <div class="mt-4 space-y-4">
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-[12rem_minmax(0,1fr)]">
                            <x-select
                                :label="__('Currency')"
                                wire:model.live="currency"
                                required
                                :options="\App\Enums\Currency::options()"
                                option-value="id"
                                option-label="name"
                                :hint="__('As in the sponsor proposal. Prices are never converted.')"
                            />
                            <x-select
                                :label="__('Base Package (Tier)')"
                                wire:model.live="packageId"
                                :options="$packages->map(function ($p) use ($packagesTaken, $currencyEnum) {
                                    $price = $p->priceFor($currencyEnum);
                                    $label = $p->name.' — '.($price !== null ? $currencyEnum->format($price) : __('no :currency price', ['currency' => $currencyEnum->value]));
                                    if ($p->quota !== null) {
                                        $taken = $packagesTaken[$p->id] ?? 0;
                                        $label .= ' · '.$taken.'/'.$p->quota.($taken >= $p->quota ? ' '.__('FULL') : '');
                                    }
                                    return ['id' => $p->id, 'name' => $label];
                                })"
                                option-value="id"
                                option-label="name"
                                :placeholder="'— '.__('No base package').' —'"
                            />
                            </div>

                            {{-- Container queries: the sidebar and stepper make the viewport width misleading here. --}}
                            <div class="@container">
                                <label class="fieldset-label mb-2 block text-sm font-semibold">{{ __('Items') }}</label>
                                <div class="grid grid-cols-1 gap-3 @2xl:grid-cols-2">
                                    @forelse ($items as $index => $item)
                                        @php
                                            $itemQuota = $item['quota'] ?? null;
                                            $taken = $itemsTaken[$item['item_id']] ?? 0;
                                            $full = $itemQuota !== null && $taken >= $itemQuota;
                                            $blocked = $full && ! $item['checked'];
                                        @endphp
                                        <div wire:key="deal-item-{{ $item['item_id'] }}" @class([
                                            '@container min-w-0 rounded-box border p-3 transition',
                                            'opacity-60' => $blocked,
                                            'border-primary bg-primary-soft' => $item['checked'],
                                            'border-base-300 hover:border-primary/40' => ! $item['checked'] && ! $blocked,
                                            'border-base-300' => $blocked,
                                        ])>
                                            <div class="flex flex-col gap-3 @md:flex-row @md:items-center @md:justify-between">
                                                {{-- Only the checkbox and its text form the label; the inputs stay outside it. --}}
                                                <label @class(['flex min-w-0 grow items-start gap-3', 'cursor-pointer' => ! $blocked, 'cursor-not-allowed' => $blocked])>
                                                    <input
                                                        type="checkbox"
                                                        class="checkbox mt-0.5 shrink-0"
                                                        wire:model.live="items.{{ $index }}.checked"
                                                        @disabled($blocked)
                                                    />
                                                    <div class="min-w-0">
                                                        <div class="text-sm font-semibold break-words">{{ $item['name'] }}</div>
                                                        <div class="flex flex-wrap items-center gap-1.5 text-xs text-base-content/50">
                                                            <span>{{ $item['is_addon'] ? __('Add-on') : __('Package item') }}</span>
                                                            @if ($itemQuota !== null)
                                                                <span class="badge badge-soft badge-xs {{ $full ? 'badge-error' : 'badge-ghost' }}">
                                                                    {{ $taken }}/{{ $itemQuota }} {{ $full ? __('Full') : __('taken') }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </label>
                                                <div class="flex flex-wrap items-start gap-2 @md:shrink-0 @md:flex-nowrap">
                                                    <div class="w-16 shrink-0 @md:w-20">
                                                        <x-input
                                                            wire:model.live="items.{{ $index }}.quantity"
                                                            class="min-w-0"
                                                            type="number"
                                                            min="0"
                                                            :placeholder="__('Qty')"
                                                            :aria-label="__('Quantity for :item', ['item' => $item['name']])"
                                                        />
                                                    </div>
                                                    @if ($item['is_addon'])
                                                        <div class="min-w-0 grow basis-48 @md:grow-0">
                                                            <x-money-input
                                                                wire:model="items.{{ $index }}.custom_price"
                                                                currency="$currency"
                                                                :prefix="$currencyEnum->prefix()"
                                                                class="min-w-0"
                                                                :placeholder="__('Price')"
                                                                :aria-label="__('Price for :item', ['item' => $item['name']])"
                                                            />
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-base-content/50">{{ __('No items in the catalog yet.') }}</p>
                                    @endforelse
                                </div>
                                @error('items') <div class="mt-1 text-error">{{ $message }}</div> @enderror
                            </div>

                            <div data-test="final-price">
                                <x-money-input
                                    :label="__('Final Price (:currency)', ['currency' => $currencyEnum->value])"
                                    wire:model.live="finalPrice"
                                    currency="$currency"
                                    :prefix="$currencyEnum->prefix()"
                                    placeholder="0"
                                    required
                                    :hint="$finalPriceManual
                                        ? __('Typed by hand — it no longer follows the package and add-on prices.')
                                        : __('Follows the package and add-on prices. Type a price to set a flat or discounted price.')"
                                />

                                {{-- How the calculated total is made up (BR-02). --}}
                                <div class="mt-3 rounded-box bg-base-200 p-4 text-sm" data-test="price-breakdown" aria-live="polite">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="eyebrow text-base-content/50">{{ __('Price breakdown') }}</span>
                                        <span @class(['badge badge-sm badge-soft', 'badge-info' => ! $finalPriceManual, 'badge-warning' => $finalPriceManual])>
                                            {{ $finalPriceManual ? __('Manual') : __('Auto') }}
                                        </span>
                                    </div>

                                    <dl class="mt-2 space-y-1">
                                        @if ($selectedPackage)
                                            <div class="flex justify-between gap-4">
                                                <dt>{{ __(':package package', ['package' => $selectedPackage->name]) }}</dt>
                                                <dd class="shrink-0 tabular-nums">{{ $rupiah($priceBreakdown['package']) }}</dd>
                                            </div>
                                        @endif
                                        @foreach ($priceBreakdown['addons'] as $addon)
                                            <div class="flex justify-between gap-4">
                                                <dt class="min-w-0 break-words">+ {{ $addon['name'] }}{{ ($addon['quantity'] ?? 1) != 1 ? ' ×'.$addon['quantity'] : '' }}</dt>
                                                <dd class="shrink-0 tabular-nums">
                                                    @if ($addon['price'] === null)
                                                        <span class="text-warning">{{ __('no price') }}</span>
                                                    @else
                                                        {{ $rupiah($addon['price']) }}
                                                    @endif
                                                </dd>
                                            </div>
                                        @endforeach
                                        @if (! $selectedPackage && $priceBreakdown['addons'] === [])
                                            <div class="text-base-content/50">{{ __('Pick a package or check add-ons to calculate a price.') }}</div>
                                        @endif
                                        <div class="flex justify-between gap-4 border-t border-base-300 pt-1 font-bold">
                                            <dt>{{ __('Calculated total') }}</dt>
                                            <dd class="shrink-0 tabular-nums">{{ $rupiah($priceBreakdown['total']) }}</dd>
                                        </div>
                                    </dl>

                                    @php($priceGap = \App\Support\PaymentTermMath::rupiah($finalPrice) - $priceBreakdown['total'])
                                    @if ($finalPriceManual)
                                        <div class="mt-3 space-y-2">
                                            @if ($priceGap !== 0)
                                                <div role="alert" class="alert alert-warning alert-soft px-3 py-2 text-xs" data-test="custom-price-mismatch">
                                                    <x-icon name="o-exclamation-triangle" class="size-4 shrink-0" />
                                                    <span>
                                                        <span class="font-semibold">{{ __('Custom price does not match the calculated total.') }}</span>
                                                        @if ($priceGap < 0)
                                                            {{ __('Final price is :amount below the calculated total.', ['amount' => $rupiah(-$priceGap)]) }}
                                                        @else
                                                            {{ __('Final price is :amount above the calculated total.', ['amount' => $rupiah($priceGap)]) }}
                                                        @endif
                                                    </span>
                                                </div>
                                            @endif
                                            <div class="flex justify-end">
                                                <x-button
                                                    :label="__('Use calculated total')"
                                                    icon="o-arrow-path"
                                                    type="button"
                                                    wire:click="useCalculatedPrice"
                                                    spinner="useCalculatedPrice"
                                                    class="btn-ghost btn-xs"
                                                    data-test="use-calculated-price"
                                                />
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="space-y-3">
                                <x-file
                                    wire:model="assetUploads"
                                    multiple
                                    :accept="\App\Models\DealAsset::acceptAttribute()"
                                    :label="__('Assets (optional)')"
                                    :hint="__('Contracts, artwork, etc. Max 50MB each. Select one or multiple files — you can add more batches before saving.')"
                                />
                                @error('assets.*') <div class="mt-1 text-error">{{ $message }}</div> @enderror
                                @error('assetUploads.*') <div class="mt-1 text-error">{{ $message }}</div> @enderror

                                @if ($assets !== [])
                                    <div class="space-y-2 rounded-box border border-base-300 p-3">
                                        <div class="text-xs font-semibold text-base-content/60">
                                            {{ trans_choice(':count file ready to upload|:count files ready to upload', count($assets), ['count' => count($assets)]) }}
                                        </div>
                                        <ul class="divide-y divide-base-200">
                                            @foreach ($assets as $i => $file)
                                                <li wire:key="queued-asset-{{ $i }}" class="flex items-center justify-between gap-3 py-1.5 text-sm">
                                                    <div class="min-w-0">
                                                        <div class="truncate font-medium">{{ $file->getClientOriginalName() }}</div>
                                                        <div class="text-xs text-base-content/50">{{ number_format($file->getSize() / 1024, 1) }} KB</div>
                                                    </div>
                                                    <x-button
                                                        type="button"
                                                        icon="o-x-mark"
                                                        class="btn-ghost btn-xs btn-square text-error"
                                                        wire:click="removeAsset({{ $i }})"
                                                        :aria-label="__('Remove :file', ['file' => $file->getClientOriginalName()])"
                                                    />
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- STEP 3 · Payment Terms --}}
                    <div @class(['hidden' => $currentStep !== 3])>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-lg font-extrabold">{{ __('Payment Terms') }}</h2>
                                <p class="mt-1 text-sm text-base-content/60">{{ __('Break the deal into payment milestones — enter each as an amount or as a % of the final price.') }}</p>
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <x-button
                                    :label="__('Split evenly')"
                                    icon="o-scale"
                                    type="button"
                                    wire:click="splitEvenly"
                                    spinner="splitEvenly"
                                    class="btn-ghost btn-sm"
                                    :disabled="$termSummary['final'] <= 0"
                                    :title="__('Divide the final price evenly over the terms below')"
                                    data-test="split-evenly"
                                />
                                <x-button :label="__('Add Term')" icon="o-plus" type="button" wire:click="addPaymentTerm" class="btn-ghost btn-sm" />
                            </div>
                        </div>

                        {{-- Running total against the final price (BR-03: they may differ). --}}
                        <div class="mt-4 rounded-box bg-base-200 p-4" data-test="term-summary" aria-live="polite">
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <div class="eyebrow text-base-content/50">{{ __('Final Price') }}</div>
                                    <div class="mt-0.5 font-extrabold tabular-nums">{{ $rupiah($termSummary['final']) }}</div>
                                </div>
                                <div>
                                    <div class="eyebrow text-base-content/50">{{ __('Terms total') }}</div>
                                    <div class="mt-0.5 font-extrabold tabular-nums">
                                        {{ $rupiah($termSummary['total']) }}
                                        @if ($termSummary['percent'] !== null)
                                            <span class="text-sm font-semibold text-base-content/60">({{ \App\Support\PaymentTermMath::formatPercent($termSummary['percent']) }}%)</span>
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <div class="eyebrow text-base-content/50">{{ $termSummary['remaining'] < 0 ? __('Over by') : __('Remaining') }}</div>
                                    <div @class([
                                        'mt-0.5 font-extrabold tabular-nums',
                                        'text-success' => $termSummary['remaining'] === 0 && $termSummary['final'] > 0,
                                        'text-warning' => $termSummary['remaining'] > 0,
                                        'text-error' => $termSummary['remaining'] < 0,
                                    ])>{{ $rupiah(abs($termSummary['remaining'])) }}</div>
                                </div>
                            </div>

                            @if ($termSummary['final'] > 0)
                                <progress
                                    @class([
                                        'progress mt-3 h-2 w-full',
                                        'progress-success' => $termSummary['remaining'] === 0,
                                        'progress-warning' => $termSummary['remaining'] > 0,
                                        'progress-error' => $termSummary['remaining'] < 0,
                                    ])
                                    value="{{ min($termSummary['total'], $termSummary['final']) }}"
                                    max="{{ $termSummary['final'] }}"
                                    aria-label="{{ __('Share of the final price covered by the terms') }}"
                                ></progress>
                                <p class="mt-2 text-xs text-base-content/60">
                                    @if ($termSummary['remaining'] === 0)
                                        {{ __('The terms add up to the final price.') }}
                                    @elseif ($termSummary['remaining'] > 0)
                                        {{ __(':amount of the final price is not in a term yet. Use "Fill remaining" on a term to add it.', ['amount' => $rupiah($termSummary['remaining'])]) }}
                                    @else
                                        {{ __('The terms exceed the final price by :amount.', ['amount' => $rupiah(-$termSummary['remaining'])]) }}
                                    @endif
                                    {{ __('Terms may differ from the final price if agreed.') }}
                                </p>
                            @else
                                <p class="mt-2 text-xs text-base-content/60">{{ __('Set the final price in step 2 to enter terms as a percentage.') }}</p>
                            @endif
                        </div>

                        <div class="mt-4 space-y-4">
                            @foreach ($paymentTerms as $index => $term)
                                @php($isSettled = in_array($term['id'] ?? null, $settledTermIds, true))
                                @php($isPercent = ! $isSettled && ($term['mode'] ?? 'amount') === 'percent')
                                <fieldset wire:key="term-{{ $term['id'] ?? 'new-'.$index }}" class="rounded-box border border-base-300 p-3" data-test="term-row">
                                    <legend class="px-1 text-xs font-bold text-base-content/60">{{ __('Term :number', ['number' => $index + 1]) }}@if ($isSettled) <span class="badge badge-soft badge-success badge-sm">{{ __('Paid — amount locked') }}</span>@endif</legend>

                                    <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_auto] md:items-start">
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <x-input :label="__('Description')" wire:model="paymentTerms.{{ $index }}.description" :placeholder="__('Termin 1 (DP 50%)')" required />
                                            <x-input :label="__('Due Date')" wire:model="paymentTerms.{{ $index }}.due_date" type="date" required />
                                        </div>

                                        <div class="flex items-start gap-1 md:pt-0">
                                            <div class="w-full md:w-64">
                                                <div class="mb-1 flex items-center justify-between gap-2">
                                                    <span class="text-sm font-semibold" id="term-{{ $index }}-amount-label">{{ $isPercent ? __('Percentage') : __('Amount (IDR)') }}</span>
                                                    <div @class(['join', 'hidden' => $isSettled]) role="radiogroup" aria-label="{{ __('Enter term :number as', ['number' => $index + 1]) }}">
                                                        <input
                                                            type="radio"
                                                            class="join-item btn btn-xs"
                                                            name="term-{{ $index }}-mode"
                                                            value="amount"
                                                            wire:model.live="paymentTerms.{{ $index }}.mode"
                                                            aria-label="Rp"
                                                            title="{{ __('Enter an amount') }}"
                                                        />
                                                        <input
                                                            type="radio"
                                                            class="join-item btn btn-xs"
                                                            name="term-{{ $index }}-mode"
                                                            value="percent"
                                                            wire:model.live="paymentTerms.{{ $index }}.mode"
                                                            aria-label="%"
                                                            title="{{ __('Enter a percentage of the final price') }}"
                                                            @disabled($termSummary['final'] <= 0 && ! $isPercent)
                                                        />
                                                    </div>
                                                </div>

                                                @if ($isSettled)
                                                    <x-input :value="$rupiah($term['amount'] ?? 0)" readonly aria-labelledby="term-{{ $index }}-amount-label" />
                                                @elseif ($isPercent)
                                                    <div wire:key="term-{{ $index }}-percent">
                                                        <x-input
                                                            wire:model.live.debounce.400ms="paymentTerms.{{ $index }}.percent"
                                                            inputmode="decimal"
                                                            suffix="%"
                                                            placeholder="0"
                                                            autocomplete="off"
                                                            aria-labelledby="term-{{ $index }}-amount-label"
                                                            :hint="'= '.$rupiah(\App\Support\PaymentTermMath::rupiah($term['amount'] ?? 0))"
                                                            error-field="paymentTerms.{{ $index }}.percent"
                                                        />
                                                    </div>
                                                @else
                                                    <div wire:key="term-{{ $index }}-amount">
                                                        <x-money-input
                                                            wire:model.live="paymentTerms.{{ $index }}.amount"
                                                            currency="$currency"
                                                            :prefix="$currencyEnum->prefix()"
                                                            placeholder="0"
                                                            :aria-label="__('Amount (:currency) for term :number', ['currency' => $currencyEnum->value, 'number' => $index + 1])"
                                                            :hint="filled($term['percent'] ?? '') ? __(':percent% of the final price', ['percent' => $term['percent']]) : null"
                                                        />
                                                    </div>
                                                @endif
                                            </div>

                                            <div @class(['flex flex-col gap-1 pt-7', 'invisible' => $isSettled])>
                                                @if ($termSummary['remaining'] !== 0 && $termSummary['final'] > 0)
                                                    <x-button
                                                        icon="o-calculator"
                                                        type="button"
                                                        wire:click="fillRemaining({{ $index }})"
                                                        spinner="fillRemaining({{ $index }})"
                                                        class="btn-ghost btn-circle btn-sm"
                                                        :aria-label="__('Fill remaining into term :number', ['number' => $index + 1])"
                                                        :tooltip-left="__('Fill remaining')"
                                                        data-test="fill-remaining"
                                                    />
                                                @endif
                                                <x-button
                                                    icon="o-trash"
                                                    type="button"
                                                    wire:click="removePaymentTerm({{ $index }})"
                                                    class="btn-ghost btn-circle btn-sm text-error"
                                                    :aria-label="__('Remove term :number', ['number' => $index + 1])"
                                                    :tooltip-left="__('Remove term')"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                            @endforeach
                        </div>

                        @if ($paymentTerms === [])
                            <p class="mt-2 text-base-content/50">{{ __('No payment terms yet.') }}</p>
                        @endif
                    </div>

                    {{-- STEP 4 · Summary --}}
                    <div @class(['hidden' => $currentStep !== 4])>
                        <h2 class="text-lg font-extrabold">{{ __('Summary') }}</h2>
                        <p class="mt-1 text-sm text-base-content/60">{{ __('Review before saving. Click a step on the left to edit.') }}</p>

                        <div class="mt-4 space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div><span class="eyebrow text-base-content/50">{{ __('Doctor') }}</span><div class="mt-1 text-sm font-semibold">{{ $selectedDoctors ?: '—' }}</div></div>
                                <div><span class="eyebrow text-base-content/50">{{ __('Company') }}</span><div class="mt-1 text-sm font-semibold">{{ $companyName ?: '—' }}</div></div>
                                <div><span class="eyebrow text-base-content/50">{{ __('PIC') }}</span><div class="mt-1 text-sm font-semibold">{{ $picName ?: '—' }}</div><div class="text-xs text-base-content/50">{{ \App\Support\ContactInfo::display($picContact) }}</div></div>
                                <div><span class="eyebrow text-base-content/50">{{ __('Package') }}</span><div class="mt-1 text-sm font-semibold">{{ $selectedPackage?->name ?? __('Custom') }}</div></div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-3">
                                <div class="rounded-box bg-base-200 p-4">
                                    <div class="eyebrow text-base-content/50">{{ __('Final Price') }}</div>
                                    <div class="mt-1 text-xl font-extrabold">{{ $rupiah($finalPrice ?: 0) }}</div>
                                    @if (\App\Support\PaymentTermMath::rupiah($finalPrice) !== $priceBreakdown['total'])
                                        <div class="mt-0.5 text-xs text-warning">{{ __('differs from calculated total (:total)', ['total' => $rupiah($priceBreakdown['total'])]) }}</div>
                                    @endif
                                </div>
                                <div class="rounded-box bg-base-200 p-4">
                                    <div class="eyebrow text-base-content/50">{{ __('Items selected') }}</div>
                                    <div class="mt-1 text-xl font-extrabold">{{ $checkedItems->count() }}</div>
                                </div>
                                <div class="rounded-box bg-base-200 p-4">
                                    <div class="eyebrow text-base-content/50">{{ __('Payment terms total') }}</div>
                                    <div class="mt-1 text-xl font-extrabold">{{ $rupiah($termsTotal) }}</div>
                                    @if ($termsTotal != (float) ($finalPrice ?: 0))
                                        <div class="mt-0.5 text-xs text-warning">{{ __('differs from final price') }}</div>
                                    @endif
                                </div>
                            </div>

                            <div>
                                <span class="eyebrow text-base-content/50">{{ __('Items') }}</span>
                                <div class="mt-1 flex flex-wrap gap-1.5">
                                    @forelse ($checkedItems as $item)
                                        <span class="badge badge-soft {{ $item['is_addon'] ? 'badge-info' : 'badge-ghost' }}">
                                            {{ $item['name'] }}{{ ($item['quantity'] ?? null) === null ? ' · '.__('shared') : (($item['quantity'] ?? 1) != 1 ? ' × '.$item['quantity'] : '') }}{{ $item['is_addon'] && $item['custom_price'] !== '' ? ' · '.$rupiah($item['custom_price']) : '' }}
                                        </span>
                                    @empty
                                        <span class="text-sm text-base-content/50">{{ __('No items selected.') }}</span>
                                    @endforelse
                                </div>
                            </div>

                            <div>
                                <span class="eyebrow text-base-content/50">{{ __('Payment Terms') }}</span>
                                <div class="mt-1 overflow-x-auto">
                                    <table class="table table-sm">
                                        <tbody>
                                            @forelse ($paymentTerms as $term)
                                                <tr>
                                                    <td class="font-semibold">{{ $term['description'] ?: '—' }}</td>
                                                    <td>{{ $term['due_date'] ?: '—' }}</td>
                                                    <td class="tabular-nums">{{ $rupiah(\App\Support\PaymentTermMath::rupiah($term['amount'] ?? 0)) }}</td>
                                                    <td class="tabular-nums text-base-content/60">{{ filled($term['percent'] ?? '') ? $term['percent'].'%' : '' }}</td>
                                                </tr>
                                            @empty
                                                <tr><td class="text-base-content/50">{{ __('No payment terms.') }}</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- Why (activity log). Required when editing an existing deal. --}}
                            <div class="rounded-box border border-base-300 p-4">
                                <span class="eyebrow text-base-content/50">{{ $deal ? __('Reason for change') : __('Remarks (optional)') }}</span>
                                <p class="mt-1 mb-3 text-xs text-base-content/60">
                                    {{ $deal
                                        ? __('Recorded in the activity log with who and when, e.g. "Dr. Oriza said on WhatsApp the agreement changed".')
                                        : __('Recorded in the activity log, e.g. where this deal came from.') }}
                                </p>
                                <x-reason-fields :required="(bool) $deal" />
                            </div>
                        </div>
                    </div>

                    {{-- Footer navigation --}}
                    <div class="mt-6 flex flex-col-reverse gap-3 border-t border-base-300 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        @if ($currentStep > 1)
                            <x-button :label="__('Back').': '.$steps[$currentStep - 1]['label']" icon="o-arrow-left" type="button" wire:click="previousStep" class="btn-ghost" />
                        @else
                            <x-button :label="__('Cancel')" :link="route('deals.index')" class="btn-ghost" />
                        @endif

                        @if ($currentStep < 4)
                            <x-button :label="__('Next').': '.$steps[$currentStep + 1]['label']" icon-right="o-arrow-right" type="button" wire:click="nextStep" class="btn-primary" spinner="nextStep" />
                        @else
                            <x-button
                                :label="$deal ? __('Save Changes') : __('Create Deal')"
                                type="button"
                                class="btn-primary"
                                x-on:click="showSaveConfirm = true"
                                spinner="save, assets, assetUploads"
                                data-test="open-save-confirm"
                            />
                        @endif
                    </div>
                </form>
            </x-card>
        </div>
    </div>

    {{-- Add doctor without leaving the wizard --}}
    <x-modal
        wire:model="showDoctorModal"
        x-on:close="$wire.closeDoctorModal()"
        :title="__('New Doctor')"
        box-class="max-w-md"
    >
        <div class="space-y-4">
            <p class="text-sm text-base-content/60">
                {{ __('Doctors are non-login initiators. A public read-only link is generated automatically.') }}
            </p>
            <x-input :label="__('Name')" wire:model="newDoctorName" :placeholder="__('Dr. Budi Santoso')" required />
            <x-phone-input
                :label="__('Phone / WhatsApp')"
                :hint="__('Optional. Digits only, e.g. 081234567890.')"
                wire:model="newDoctorPhone"
            />
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <x-button :label="__('Cancel')" type="button" class="btn-ghost" wire:click="closeDoctorModal" />
            <x-button :label="__('Create Doctor')" type="button" class="btn-primary" wire:click="createDoctor" spinner="createDoctor" />
        </div>
    </x-modal>

    {{-- Add PIC without leaving the wizard --}}
    <x-modal
        wire:model="showPicModal"
        x-on:close="$wire.closePicModal()"
        :title="__('New PIC')"
        box-class="max-w-md"
    >
        <div class="space-y-4">
            <p class="text-sm text-base-content/60">
                {{ __('Person in Charge from the sponsor company.') }}
            </p>
            <x-input :label="__('Name')" wire:model="newPicName" :placeholder="__('Budi Santoso')" required />
            <x-phone-input
                :label="__('Phone / WhatsApp')"
                :hint="__('Digits only, e.g. 081234567890.')"
                wire:model="newPicPhone"
                required
            />
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <x-button :label="__('Cancel')" type="button" class="btn-ghost" wire:click="closePicModal" />
            <x-button :label="__('Create PIC')" type="button" class="btn-primary" wire:click="createPic" spinner="createPic" />
        </div>
    </x-modal>

    {{-- Add company without leaving the wizard --}}
    <x-modal
        wire:model="showCompanyModal"
        x-on:close="$wire.closeCompanyModal()"
        :title="__('New Company')"
        box-class="max-w-md"
    >
        <div class="space-y-4">
            <p class="text-sm text-base-content/60">
                {{ __('Enter the sponsor company name. It will be saved when the deal is created.') }}
            </p>
            <x-input :label="__('Company Name')" wire:model="newCompanyName" placeholder="PT Contoh Sejahtera" required />
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <x-button :label="__('Cancel')" type="button" class="btn-ghost" wire:click="closeCompanyModal" />
            <x-button :label="__('Add Company')" type="button" class="btn-primary" wire:click="createCompany" spinner="createCompany" />
        </div>
    </x-modal>

    {{-- Confirmation modal before creating/saving deal on Step 4 --}}
    <dialog class="modal" :class="{ 'modal-open': showSaveConfirm }" x-on:keydown.escape.window="showSaveConfirm = false" data-test="save-confirm-modal">
        <div class="modal-box max-w-lg">
            <h3 class="text-lg font-extrabold">
                {{ $deal ? __('Confirm Save Changes') : __('Confirm Create Deal') }}
            </h3>
            <p class="mt-1 text-sm text-base-content/60">
                {{ $isFinalized ? __('Please review these key details before saving. The deal stays final.') : __('Please review these key details before saving the deal as a draft.') }}
            </p>

            <div class="mt-4 space-y-2 rounded-box bg-base-200 p-4 text-sm">
                <div class="flex justify-between gap-4">
                    <span class="text-base-content/60">{{ __('Doctor') }}</span>
                    <span class="font-semibold text-end">{{ $selectedDoctors ?: '—' }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-base-content/60">{{ __('Company') }}</span>
                    <span class="font-semibold text-end">{{ $companyName ?: '—' }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-base-content/60">{{ __('PIC') }}</span>
                    <span class="font-semibold text-end">
                        {{ $picName ?: '—' }}{{ $picContact !== '' ? ' · '.\App\Support\ContactInfo::display($picContact) : '' }}
                    </span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-base-content/60">{{ __('Package') }}</span>
                    <span class="font-semibold text-end">{{ $selectedPackage?->name ?? __('Custom') }} ({{ $checkedItems->count() }} {{ __('items') }})</span>
                </div>
                <div class="flex justify-between gap-4 border-t border-base-300 pt-2">
                    <span class="text-base-content/60">{{ __('Final Price') }}</span>
                    <span class="font-extrabold tabular-nums">{{ $rupiah($finalPrice ?: 0) }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-base-content/60">{{ __('Payment Terms') }}</span>
                    <span class="font-semibold tabular-nums">{{ count($paymentTerms) }} {{ __('terms') }} · {{ $rupiah($termsTotal) }}</span>
                </div>
            </div>

            @if (\App\Support\PaymentTermMath::rupiah($finalPrice) !== $priceBreakdown['total'] || $termsTotal != (float) ($finalPrice ?: 0))
                <div role="alert" class="alert alert-warning alert-soft mt-3 px-3 py-2 text-xs">
                    <x-icon name="o-exclamation-triangle" class="size-4 shrink-0" />
                    <div class="space-y-0.5">
                        @if (\App\Support\PaymentTermMath::rupiah($finalPrice) !== $priceBreakdown['total'])
                            <div>{{ __('Final price differs from calculated total (:total).', ['total' => $rupiah($priceBreakdown['total'])]) }}</div>
                        @endif
                        @if ($termsTotal != (float) ($finalPrice ?: 0))
                            <div>{{ __('Payment terms total differs from final price.') }}</div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="modal-action">
                <x-button :label="__('Cancel')" type="button" class="btn-ghost" x-on:click="showSaveConfirm = false" />
                <x-button
                    :label="$deal ? __('Confirm & Save Changes') : __('Confirm & Create Deal')"
                    type="button"
                    class="btn-primary"
                    wire:click="save"
                    x-on:click="showSaveConfirm = false"
                    spinner="save, assets, assetUploads"
                    data-test="confirm-save-deal"
                />
            </div>
        </div>
        <form method="dialog" class="modal-backdrop">
            <button type="button" x-on:click="showSaveConfirm = false">close</button>
        </form>
    </dialog>
</section>
