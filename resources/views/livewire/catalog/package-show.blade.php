<section class="w-full">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ $package->name }}</h1>
                <p class="mt-1 text-base-content/60">{{ \App\Support\Money::format($package->default_price, 'IDR') }}@if ($package->price_usd !== null) · {{ \App\Support\Money::format($package->price_usd, 'USD') }}@endif</p>
            </div>
            <div class="flex gap-3">
                <x-button :label="__('Back')" icon="o-arrow-left" :link="route('catalog.packages.index')" class="btn-ghost" />
                <x-button :label="__('Edit')" icon="o-pencil" :link="route('catalog.packages.edit', $package)" class="btn-ghost" />
            </div>
        </div>

        {{-- Quota + tier facts --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <x-card>
                <h3 class="eyebrow text-base-content/50">{{ __('Quota') }}</h3>
                <div class="mt-2 text-2xl font-extrabold">{{ $taken }} / {{ $package->quota ?? '∞' }}</div>
                <p class="mt-1 text-sm text-base-content/60">
                    @if ($package->quota === null)
                        {{ __('Unlimited') }}
                    @elseif ($taken >= $package->quota)
                        <span class="text-error">{{ __('Full') }}</span>
                    @else
                        {{ __(':n slots remaining', ['n' => $package->quota - $taken]) }}
                    @endif
                </p>
            </x-card>
            <x-card>
                <h3 class="eyebrow text-base-content/50">{{ __('Booths') }}</h3>
                <div class="mt-2 text-2xl font-extrabold">{{ $package->boothUnits() }}</div>
                <p class="mt-1 text-sm text-base-content/60">{{ __('3 × 3 m units') }}</p>
            </x-card>
            <x-card>
                <h3 class="eyebrow text-base-content/50">{{ __('Area') }}</h3>
                <div class="mt-2 text-2xl font-extrabold">{{ $package->areaM2() }} m²</div>
                <p class="mt-1 text-sm text-base-content/60">{{ __('Raw floor plot') }}</p>
            </x-card>
            <x-card>
                <h3 class="eyebrow text-base-content/50">{{ __('Comp. Registrations') }}</h3>
                <div class="mt-2 text-2xl font-extrabold">{{ $package->compRegistrations() }}</div>
                <p class="mt-1 text-sm text-base-content/60">{{ __('pax') }}</p>
            </x-card>
        </div>

        <x-card>
            <h3 class="eyebrow text-base-content/50">{{ __('Items in Package') }}</h3>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @forelse ($package->items as $item)
                    <a href="{{ route('catalog.items.show', $item) }}" wire:navigate class="badge badge-soft badge-ghost h-auto min-h-6 py-1 text-start">
                        {{ $item->name }}{{ $item->getAttribute('pivot')->quantity === null ? ' · '.__('shared') : ' × '.$item->getAttribute('pivot')->quantity }}
                    </a>
                @empty
                    <span class="text-sm text-base-content/50">{{ __('No items in this package.') }}</span>
                @endforelse
            </div>
        </x-card>

        {{-- Sponsors who took it --}}
        <x-card>
            <h2 class="text-lg font-extrabold">{{ __('Sponsors on this package') }}</h2>

            <div class="mt-4 overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Sponsor') }}</th>
                            <th class="hidden sm:table-cell">{{ __('Deal #') }}</th>
                            <th>{{ __('Final Price') }}</th>
                            <th class="hidden sm:table-cell">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($deals as $deal)
                            <tr wire:key="deal-{{ $deal->id }}">
                                <td class="font-semibold">
                                    <a href="{{ route('sponsors.show', $deal->sponsor) }}" class="link link-primary" wire:navigate>{{ $deal->sponsor->company_name }}</a>
                                    {{-- Phone: deal number + status under the sponsor --}}
                                    <div class="mt-1 flex flex-wrap items-center gap-2 font-normal sm:hidden">
                                        <a href="{{ route('deals.show', $deal) }}" class="link text-xs" wire:navigate>{{ $deal->deal_number }}</a>
                                        <span class="badge badge-soft badge-sm {{ $deal->status === \App\Enums\DealStatus::Finalized ? 'badge-success' : 'badge-ghost' }}">{{ $deal->status->label() }}</span>
                                    </div>
                                </td>
                                <td class="hidden sm:table-cell">
                                    <a href="{{ route('deals.show', $deal) }}" class="link" wire:navigate>{{ $deal->deal_number }}</a>
                                </td>
                                <td class="whitespace-nowrap">{{ $deal->money($deal->final_price) }}</td>
                                <td class="hidden sm:table-cell">
                                    <span class="badge badge-soft {{ $deal->status === \App\Enums\DealStatus::Finalized ? 'badge-success' : 'badge-ghost' }}">
                                        {{ $deal->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-base-content/50">{{ __('No sponsors on this package yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</section>
