<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ __('Deals') }}</h1>
                <p class="mt-1 text-base-content/60">{{ __('All sponsorship deals, centrally tracked.') }}</p>
            </div>
            @if (auth()->user()->isJ4u())
                <x-button :label="__('New Deal')" icon="o-plus" :link="route('deals.create')" class="btn-primary" />
            @endif
        </div>

        <x-card>
            <div class="flex flex-col gap-3 sm:flex-row">
                <x-input
                    wire:model.live.debounce.300ms="search"
                    :aria-label="__('Search')"
                    icon="o-magnifying-glass"
                    :placeholder="__('Search sponsor...')"
                    class="w-full sm:max-w-sm"
                />
                <x-select
                    wire:model.live="status"
                    class="w-full sm:w-48"
                    :options="collect($statuses)->map(fn ($s) => ['id' => $s->value, 'name' => $s->label()])"
                    option-value="id"
                    option-label="name"
                    :placeholder="__('All statuses')"
                />
            </div>

            {{-- Mobile card list --}}
            <div class="mt-4 divide-y divide-base-300 md:hidden">
                @forelse ($deals as $deal)
                    <div wire:key="mobile-deal-{{ $deal->id }}" class="space-y-2 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('deals.show', $deal) }}" wire:navigate class="link link-primary font-bold">{{ $deal->deal_number }}</a>
                                <div class="truncate font-semibold">{{ $deal->sponsor->company_name }}</div>
                                <div class="text-xs text-base-content/60">{{ $deal->doctor->name }}</div>
                            </div>
                            <span class="badge badge-soft shrink-0 {{ $deal->status === \App\Enums\DealStatus::Finalized ? 'badge-success' : 'badge-ghost' }}">
                                {{ $deal->status->label() }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <x-tier-badge :package="$deal->package" />
                            <span class="font-bold tabular-nums">Rp {{ number_format((float) $deal->final_price, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-sm text-base-content/50">{{ __('No deals found.') }}</div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Deal #') }}</th>
                            <th>{{ __('Sponsor') }}</th>
                            <th class="lg:hidden xl:table-cell">{{ __('Doctor') }}</th>
                            <th>{{ __('Level') }}</th>
                            <th>{{ __('Final Price') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($deals as $deal)
                            <tr wire:key="table-deal-{{ $deal->id }}">
                                <td class="font-semibold">
                                    <a href="{{ route('deals.show', $deal) }}" wire:navigate class="link link-primary">{{ $deal->deal_number }}</a>
                                </td>
                                <td>{{ $deal->sponsor->company_name }}</td>
                                <td class="lg:hidden xl:table-cell">{{ $deal->doctor->name }}</td>
                                <td><x-tier-badge :package="$deal->package" /></td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) $deal->final_price, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge badge-soft {{ $deal->status === \App\Enums\DealStatus::Finalized ? 'badge-success' : 'badge-ghost' }}">
                                        {{ $deal->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-base-content/50">{{ __('No deals found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</section>
