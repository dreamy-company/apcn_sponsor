<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ __('Sponsors') }}</h1>
                <p class="mt-1 text-base-content/60">{{ __('Companies sponsoring APCN 2027 and the deals they took.') }}</p>
            </div>
        </div>

        <x-card>
            <x-input
                wire:model.live.debounce.300ms="search"
                :aria-label="__('Search')"
                icon="o-magnifying-glass"
                :placeholder="__('Search sponsors...')"
                class="w-full sm:max-w-sm"
            />

            {{-- Mobile card list --}}
            <div class="mt-4 divide-y divide-base-300 md:hidden">
                @forelse ($sponsors as $sponsor)
                    <div wire:key="mobile-sponsor-{{ $sponsor->id }}" class="space-y-2 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('sponsors.show', $sponsor) }}" class="link link-primary font-bold" wire:navigate>{{ $sponsor->company_name }}</a>
                                <div class="text-xs text-base-content/60">
                                    {{ $sponsor->pic_name }} · {{ \App\Support\ContactInfo::display($sponsor->pic_contact) }}
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <x-button :tooltip-left="__('View')" :aria-label="__('View')" icon="o-eye" :link="route('sponsors.show', $sponsor)" class="btn-ghost btn-sm btn-square" />
                                @if ($sponsor->deals_count === 0)
                                    <x-button :tooltip-left="__('Delete')" :aria-label="__('Delete')"
                                        icon="o-trash"
                                        wire:click="delete({{ $sponsor->id }})"
                                        wire:confirm="{{ __('Delete this sponsor?') }}"
                                        class="btn-ghost btn-sm btn-square text-error"
                                    />
                                @endif
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <div class="flex items-center gap-2">
                                <x-tier-badge :package="$sponsor->topPackage()" />
                                <span class="text-xs text-base-content/60">{{ $sponsor->deals_count }} {{ __('Deals') }}</span>
                            </div>
                            <span class="font-bold tabular-nums">Rp {{ number_format((float) $sponsor->deals_sum_final_price, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-sm text-base-content/50">{{ __('No sponsors yet.') }}</div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Company') }}</th>
                            <th>{{ __('Level') }}</th>
                            <th class="hidden xl:table-cell">{{ __('PIC') }}</th>
                            <th>{{ __('Deals') }}</th>
                            <th>{{ __('Total Value') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sponsors as $sponsor)
                            <tr wire:key="{{ $sponsor->id }}">
                                <td class="font-semibold">
                                    <a href="{{ route('sponsors.show', $sponsor) }}" class="link link-primary" wire:navigate>{{ $sponsor->company_name }}</a>
                                </td>
                                <td><x-tier-badge :package="$sponsor->topPackage()" /></td>
                                <td class="hidden xl:table-cell">
                                    <div>{{ $sponsor->pic_name }}</div>
                                    <div class="text-xs text-base-content/50">{{ \App\Support\ContactInfo::display($sponsor->pic_contact) }}</div>
                                </td>
                                <td>{{ $sponsor->deals_count }}</td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) $sponsor->deals_sum_final_price, 0, ',', '.') }}</td>
                                <td>
                                    <div class="flex gap-1">
                                        <x-button :tooltip-left="__('View')" :aria-label="__('View')" icon="o-eye" :link="route('sponsors.show', $sponsor)" class="btn-ghost btn-sm btn-square" />
                                        @if ($sponsor->deals_count === 0)
                                            <x-button :tooltip-left="__('Delete')" :aria-label="__('Delete')"
                                                icon="o-trash"
                                                wire:click="delete({{ $sponsor->id }})"
                                                wire:confirm="{{ __('Delete this sponsor?') }}"
                                                class="btn-ghost btn-sm btn-square text-error"
                                            />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-base-content/50">{{ __('No sponsors yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</section>
