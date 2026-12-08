<section class="w-full">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ __('Edit Payment Terms') }}</h1>
                <p class="mt-1 text-sm text-base-content/60">
                    {{ $deal->deal_number }} · {{ $deal->sponsor?->company_name }} · {{ __('Final price') }} {{ $deal->money($deal->final_price) }}
                </p>
            </div>
            <x-button :label="__('Back')" icon="o-arrow-left" :link="route('deals.show', $deal)" class="btn-ghost" />
        </div>

        <form wire:submit="save" class="space-y-6">
            <x-card>
                <p class="text-sm text-base-content/60">
                    {{ __('Add, split or reschedule terms. Paid terms (or terms with a transfer proof) keep their amount and cannot be removed.') }}
                </p>

                <div class="mt-4 space-y-3">
                    @foreach ($termRows as $index => $row)
                        <div wire:key="term-row-{{ $index }}-{{ $row['id'] ?? 'new' }}" class="rounded-box border border-base-300 p-4">
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold uppercase text-base-content/50">{{ __('Term :number', ['number' => $index + 1]) }}</span>
                                <div class="flex items-center gap-1">
                                    @if ($row['settled'])
                                        <span class="badge badge-soft badge-success badge-sm">{{ __('Paid — amount locked') }}</span>
                                    @elseif ($row['id'] === null)
                                        <span class="badge badge-soft badge-info badge-sm">{{ __('New') }}</span>
                                    @endif
                                    @unless ($row['settled'])
                                        <x-button
                                            icon="o-trash"
                                            type="button"
                                            wire:click="removeTermRow({{ $index }})"
                                            class="btn-ghost btn-circle btn-xs text-error"
                                            :aria-label="__('Remove term :number', ['number' => $index + 1])"
                                        />
                                    @endunless
                                </div>
                            </div>
                            <div class="grid gap-3 md:grid-cols-3">
                                <x-input :label="__('Description')" wire:model="termRows.{{ $index }}.description" />
                                <x-input :label="__('Due Date')" type="date" wire:model="termRows.{{ $index }}.due_date" />
                                @if ($row['settled'])
                                    <x-input :label="__('Amount')" :value="$deal->money($row['amount'])" readonly />
                                @else
                                    <x-money-input
                                        :label="__('Amount (:currency)', ['currency' => $deal->currency->value])"
                                        wire:model.live="termRows.{{ $index }}.amount"
                                        :currency="$deal->currency->value"
                                        placeholder="0"
                                    />
                                @endif
                            </div>
                        </div>
                    @endforeach
                    @error('termRows') <div class="text-xs text-error">{{ $message }}</div> @enderror
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                    <x-button :label="__('Add Term')" icon="o-plus" type="button" wire:click="addTermRow" class="btn-soft btn-primary btn-sm" />
                    <div class="text-sm">
                        <span class="text-base-content/60">{{ __('Total terms') }}:</span>
                        <span class="font-bold tabular-nums">{{ $deal->money($termsTotal) }}</span>
                        <span class="text-base-content/40">/ {{ $deal->money($deal->final_price) }}</span>
                    </div>
                </div>
            </x-card>

            <x-card>
                <h2 class="mb-4 text-lg font-extrabold">{{ __('Reason for the change') }}</h2>
                <x-reason-fields />
            </x-card>

            <div class="flex justify-end gap-2">
                <x-button :label="__('Cancel')" :link="route('deals.show', $deal)" class="btn-ghost" />
                <x-button :label="__('Save Terms')" type="submit" class="btn-primary" spinner="save" />
            </div>
        </form>
    </div>
</section>
