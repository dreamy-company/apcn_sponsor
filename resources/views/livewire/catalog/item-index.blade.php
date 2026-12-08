<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ __('Items') }}</h1>
                <p class="mt-1 text-base-content/60">{{ __('Sponsorship deliverables from the prospectus.') }}</p>
            </div>
            <x-button :label="__('New Item')" icon="o-plus" :link="route('catalog.items.create')" class="btn-primary" />
        </div>

        <x-card>
            <x-input
                wire:model.live.debounce.300ms="search"
                :aria-label="__('Search')"
                icon="o-magnifying-glass"
                :placeholder="__('Search items...')"
                class="w-full sm:max-w-sm"
            />

            {{-- Mobile card list --}}
            <div class="mt-4 divide-y divide-base-300 md:hidden">
                @forelse ($items as $item)
                    <div wire:key="mobile-item-{{ $item->id }}" class="space-y-2 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('catalog.items.show', $item) }}" class="link link-primary font-bold" wire:navigate>{{ $item->name }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @if ($item->type)
                                        <span class="badge badge-soft badge-xs {{ $typeTones[$item->type] ?? 'badge-ghost' }}">{{ ucfirst($item->type) }}</span>
                                    @endif
                                    @if ($item->sharing)
                                        <span class="badge badge-xs {{ $item->sharing->tone() }}">{{ $item->sharing->label() }}</span>
                                    @endif
                                    <span class="badge badge-soft badge-xs {{ $item->requires_material ? 'badge-warning' : 'badge-ghost' }}">
                                        {{ $item->requires_material ? __('Material: Required') : __('Material: None') }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <x-button :tooltip-left="__('Edit')" :aria-label="__('Edit')" icon="o-pencil" :link="route('catalog.items.edit', $item)" class="btn-ghost btn-sm btn-square" />
                                <x-button :tooltip-left="__('Delete')" :aria-label="__('Delete')"
                                    icon="o-trash"
                                    wire:click="delete({{ $item->id }})"
                                    wire:confirm="{{ __('Delete this item?') }}"
                                    class="btn-ghost btn-sm btn-square text-error"
                                />
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="font-semibold tabular-nums">
                                {{ $item->default_price !== null ? \App\Support\Money::format($item->default_price, 'IDR') : '—' }}@if ($item->price_usd !== null)<span class="block text-xs text-base-content/60">{{ \App\Support\Money::format($item->price_usd, 'USD') }}</span>@endif
                            </span>
                            <span class="badge badge-soft badge-sm whitespace-nowrap {{ $item->quota !== null && ($takenUnits[$item->id] ?? 0) >= $item->quota ? 'badge-error' : 'badge-ghost' }}">
                                {{ __('Quota') }}: {{ $takenUnits[$item->id] ?? 0 }} / {{ $item->quota ?? '∞' }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-sm text-base-content/50">{{ __('No items yet.') }}</div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th class="hidden xl:table-cell">{{ __('Type') }}</th>
                            <th class="hidden xl:table-cell">{{ __('Sharing') }}</th>
                            <th>{{ __('Price') }}</th>
                            <th>{{ __('Quota') }}</th>
                            <th class="hidden 2xl:table-cell">{{ __('Material') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr wire:key="{{ $item->id }}">
                                <td class="min-w-48 font-semibold">
                                    <a href="{{ route('catalog.items.show', $item) }}" class="link link-primary" wire:navigate>{{ $item->name }}</a>
                                </td>
                                <td class="hidden xl:table-cell">
                                    @if ($item->type)
                                        <span class="badge badge-soft {{ $typeTones[$item->type] ?? 'badge-ghost' }}">
                                            {{ ucfirst($item->type) }}
                                        </span>
                                    @else
                                        <span class="text-base-content/40">—</span>
                                    @endif
                                </td>
                                <td class="hidden xl:table-cell">
                                    @if ($item->sharing)
                                        <span class="badge whitespace-nowrap {{ $item->sharing->tone() }}">
                                            {{ $item->sharing->label() }}
                                        </span>
                                    @else
                                        <span class="text-base-content/40">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    {{ $item->default_price !== null ? \App\Support\Money::format($item->default_price, 'IDR') : '—' }}@if ($item->price_usd !== null)<span class="block text-xs text-base-content/60">{{ \App\Support\Money::format($item->price_usd, 'USD') }}</span>@endif
                                </td>
                                <td>
                                    <span class="badge badge-soft whitespace-nowrap {{ $item->quota !== null && ($takenUnits[$item->id] ?? 0) >= $item->quota ? 'badge-error' : 'badge-ghost' }}">
                                        {{ $takenUnits[$item->id] ?? 0 }} / {{ $item->quota ?? '∞' }}
                                    </span>
                                </td>
                                <td class="hidden 2xl:table-cell">
                                    <span class="badge badge-soft {{ $item->requires_material ? 'badge-warning' : 'badge-ghost' }}">
                                        {{ $item->requires_material ? __('Required') : __('None') }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex gap-1">
                                        <x-button :tooltip-left="__('Edit')" :aria-label="__('Edit')" icon="o-pencil" :link="route('catalog.items.edit', $item)" class="btn-ghost btn-sm btn-square" />
                                        <x-button :tooltip-left="__('Delete')" :aria-label="__('Delete')"
                                            icon="o-trash"
                                            wire:click="delete({{ $item->id }})"
                                            wire:confirm="{{ __('Delete this item?') }}"
                                            class="btn-ghost btn-sm btn-square text-error"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-base-content/50">{{ __('No items yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</section>
