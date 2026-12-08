<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ $package ? __('Edit Package') : __('New Package') }}</h1>
                <p class="mt-1 text-base-content/60">{{ __('A package (tier) bundles several items at a default price.') }}</p>
            </div>
            <x-button :label="__('Back')" icon="o-arrow-left" :link="route('catalog.packages.index')" class="btn-ghost" />
        </div>

        <x-card>
            <x-form wire:submit="save" novalidate>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-input :label="__('Name')" wire:model="name" :placeholder="__('Diamond')" required />
                    <x-money-input :label="__('Price (IDR)')" wire:model="defaultPrice" placeholder="0" required />
                    <x-money-input :label="__('Price (USD)')" :hint="__('From the proposal. Never converted from IDR.')" wire:model="priceUsd" currency="USD" placeholder="0" />
                    <x-input :label="__('Quota')" :hint="__('Blank = unlimited')" wire:model="quota" type="number" min="0" :placeholder="__('Unlimited')" />
                </div>

                <hr class="border-base-300">

                <fieldset>
                    <legend class="fieldset-legend">{{ __('Items in Package') }}</legend>
                    <p class="mb-2 text-xs text-base-content/50">{{ __('Qty = units included in the tier (booths, registrations, sessions). Leave blank for a shared inclusion.') }}</p>

                    <div class="space-y-2">
                        @forelse ($items as $item)
                            <div wire:key="package-item-{{ $item->id }}" class="flex flex-col gap-2 rounded-box border border-base-300 p-3 sm:flex-row sm:items-center sm:gap-3">
                                <div class="grow">
                                    <x-checkbox
                                        :label="$item->name"
                                        wire:model="selectedItems"
                                        value="{{ $item->id }}"
                                        omit-error
                                    />
                                </div>
                                <x-input
                                    wire:model="itemQuantities.{{ $item->id }}"
                                    type="number"
                                    min="0"
                                    class="w-full sm:w-24"
                                    :placeholder="__('shared')"
                                    :aria-label="__('Quantity for :item', ['item' => $item->name])"
                                />
                            </div>
                        @empty
                            <p class="text-base-content/50">{{ __('No items in the catalog yet.') }}</p>
                        @endforelse
                    </div>

                    @error('selectedItems') <div class="mt-1 text-error">{{ $message }}</div> @enderror
                </fieldset>

                <x-slot:actions>
                    <x-button :label="__('Cancel')" :link="route('catalog.packages.index')" class="btn-ghost" />
                    <x-button :label="$package ? __('Save Changes') : __('Create Package')" type="submit" class="btn-primary" spinner="save" />
                </x-slot:actions>
            </x-form>
        </x-card>
    </div>
</section>
