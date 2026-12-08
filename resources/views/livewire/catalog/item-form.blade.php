<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ $item ? __('Edit Item') : __('New Item') }}</h1>
                <p class="mt-1 text-base-content/60">{{ __('An item is a single sponsorship deliverable.') }}</p>
            </div>
            <x-button :label="__('Back')" icon="o-arrow-left" :link="route('catalog.items.index')" class="btn-ghost" />
        </div>

        <x-card>
            <x-form wire:submit="save" novalidate>
                <x-input :label="__('Name')" wire:model="name" :placeholder="__('Booth 3x3m')" required />

                <x-input
                    :label="__('Type')"
                    :hint="__('optional')"
                    wire:model="type"
                    :placeholder="__('booth, symposium, naming, advertising, digital...')"
                />

                <x-select
                    :label="__('Sharing')"
                    :hint="__('How the placement is shared between sponsors.')"
                    wire:model="sharing"
                    :options="$sharingOptions"
                    option-value="id"
                    option-label="name"
                    :placeholder="__('Not specified')"
                />

                <x-money-input
                    :label="__('Price (IDR)')"
                    :hint="__('Rate-card price when sold separately as an add-on. Leave blank if quoted per deal.')"
                    wire:model="defaultPrice"
                    placeholder="0"
                />

                <x-money-input
                    :label="__('Price (USD)')"
                    :hint="__('USD rate-card price from the proposal. Never converted from IDR.')"
                    wire:model="priceUsd"
                    currency="USD"
                    placeholder="0"
                />

                <x-input
                    :label="__('Quota')"
                    :hint="__('Max sponsors who can take this item. Leave blank for unlimited.')"
                    wire:model="quota"
                    type="number"
                    min="0"
                    :placeholder="__('Unlimited')"
                />

                <div class="rounded-box border border-base-300 p-3">
                    <x-toggle
                        :label="__('Requires Material')"
                        :hint="__('Generates a material checklist item when a deal is finalized.')"
                        wire:model="requiresMaterial"
                        right
                    />
                </div>

                <x-slot:actions>
                    <x-button :label="__('Cancel')" :link="route('catalog.items.index')" class="btn-ghost" />
                    <x-button :label="$item ? __('Save Changes') : __('Create Item')" type="submit" class="btn-primary" spinner="save" />
                </x-slot:actions>
            </x-form>
        </x-card>
    </div>
</section>
