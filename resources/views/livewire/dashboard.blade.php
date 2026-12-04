<section class="w-full">
    <div class="space-y-6">
        {{-- Gradient hero header --}}
        <div class="bg-gradient-brand rounded-box p-6 text-white shadow-soft-lg">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold tracking-tight">{{ __('Dashboard') }}</h1>
                        <span class="badge border-white/25 bg-white/15 text-white">{{ __('APCN 2027') }}</span>
                    </div>
                    <p class="mt-1 text-sm text-white/70">
                        @if (auth()->user()->isJ4u())
                            {{ __('Sponsorship overview for APCN 2027.') }}
                        @else
                            {{ __('Your sponsorship deals at a glance.') }}
                        @endif
                    </p>
                </div>

                @if (auth()->user()->isJ4u())
                    <a href="{{ route('deals.create') }}" wire:navigate
                       class="btn w-full shrink-0 border-0 bg-gold text-neutral hover:bg-brand-amber sm:w-auto">
                        <x-icon name="o-plus" class="h-5 w-5" />
                        {{ __('New Deal') }}
                    </a>
                @endif
            </div>
        </div>

        {{-- Indicator cards --}}
        @php
            $cards = [
                ['icon' => 'o-banknotes', 'tone' => 'primary', 'value' => 'Rp '.number_format((float) $summary['totalCommitted'], 0, ',', '.'), 'label' => __('Total Committed'), 'sub' => $summary['finalizedCount'].' '.__('finalized deals')],
                ['icon' => 'o-briefcase', 'tone' => 'info', 'value' => $summary['dealsCount'], 'label' => __('Active Deals'), 'sub' => $summary['draftCount'].' '.__('drafts').' · '.$summary['finalizedCount'].' '.__('finalized')],
                ['icon' => 'o-check-circle', 'tone' => 'success', 'value' => 'Rp '.number_format((float) $summary['paidAmount'], 0, ',', '.'), 'label' => __('Payments Received'), 'sub' => __('received from sponsors')],
                ['icon' => 'o-clock', 'tone' => 'error', 'value' => 'Rp '.number_format((float) $summary['outstandingAmount'], 0, ',', '.'), 'label' => __('Outstanding'), 'sub' => __('awaiting payment')],
                ['icon' => 'o-cube', 'tone' => 'primary', 'value' => $summary['materialReceived'].' / '.$summary['materialTotal'], 'label' => __('Materials'), 'sub' => __('received of all required')],
                ['icon' => 'o-document-text', 'tone' => 'warning', 'value' => $summary['draftCount'], 'label' => __('Drafts'), 'sub' => __('awaiting finalization')],
            ];
        @endphp

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($cards as $card)
                <div class="card bg-base-100 p-4 transition-shadow hover:shadow-soft-lg">
                    <div @class([
                        'flex size-9 items-center justify-center rounded-selector',
                        'bg-primary-soft text-primary' => $card['tone'] === 'primary',
                        'bg-info-soft text-info' => $card['tone'] === 'info',
                        'bg-success-soft text-success' => $card['tone'] === 'success',
                        'bg-error-soft text-error' => $card['tone'] === 'error',
                        'bg-warning-soft text-warning' => $card['tone'] === 'warning',
                    ])>
                        <x-icon :name="$card['icon']" class="size-4" />
                    </div>
                    <div class="mt-3 break-words text-xl font-extrabold tracking-tight sm:text-2xl">{{ $card['value'] }}</div>
                    <p class="mt-1 text-sm font-semibold text-base-content/70">{{ $card['label'] }}</p>
                    <p class="mt-0.5 text-xs text-base-content/40">{{ $card['sub'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Public report link (J4U only) --}}
        @if (auth()->user()->isJ4u() && $reportUrl)
            <div class="card bg-base-100 p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex size-9 items-center justify-center rounded-selector bg-primary-soft text-primary">
                            <x-icon name="o-document-chart-bar" class="size-4" />
                        </div>
                        <div>
                            <h2 class="text-sm font-extrabold">{{ __('Public Report') }}</h2>
                            <p class="text-xs text-base-content/50">{{ __('Share a read-only sponsorship report. Recipients open the link and enter the access code below.') }}</p>
                        </div>
                    </div>
                    <x-button
                        :label="__('Regenerate')"
                        icon="o-arrow-path"
                        wire:click="regenerateReportLink"
                        wire:confirm="{{ __('Generate a new link? The current link will stop working.') }}"
                        class="btn-ghost btn-sm"
                        spinner="regenerateReportLink"
                    />
                </div>

                {{-- Shareable link --}}
                <x-copy-field class="mt-4" :label="__('Report link')" :value="$reportUrl" :copy-label="__('Copy link')" />

                {{-- Access code --}}
                <div class="mt-4">
                    <form wire:submit="saveAccessCode" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                        <x-copy-field class="grow" :label="__('Access code')" wire:model="accessCode" :placeholder="__('Enter a new code')" />
                        <x-button :label="__('Save code')" type="submit" icon="o-check" class="btn-primary btn-sm h-12 w-full sm:w-auto" spinner="saveAccessCode" />
                    </form>
                    <p class="mt-1.5 text-xs text-base-content/40">{{ __('This code unlocks both the report and the per-doctor links. Share it with report recipients.') }}</p>
                </div>
            </div>
        @endif

        {{-- Recent deals --}}
        <div class="card overflow-hidden bg-base-100">
            <div class="flex flex-col gap-3 border-b border-base-300 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex size-9 items-center justify-center rounded-selector bg-base-200 text-base-content/60">
                        <x-icon name="o-clipboard-document-list" class="size-4" />
                    </div>
                    <div>
                        <h2 class="text-sm font-extrabold">{{ __('Recent Deals') }}</h2>
                        <p class="text-xs text-base-content/50">{{ __('Latest sponsorship activity') }}</p>
                    </div>
                </div>
                <a href="{{ route('deals.index') }}" wire:navigate class="link link-primary text-sm font-semibold">{{ __('View all') }} →</a>
            </div>

            {{-- Mobile card list --}}
            <div class="divide-y divide-base-300 md:hidden">
                @forelse ($recentDeals as $deal)
                    <div wire:key="mobile-deal-{{ $deal->id }}" class="space-y-2 p-4">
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
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-sm">
                            <x-tier-badge :package="$deal->package" />
                            <div class="text-end">
                                <div class="font-bold tabular-nums">Rp {{ number_format((float) $deal->final_price, 0, ',', '.') }}</div>
                                @if ((float) $deal->paid_total > 0)
                                    <div class="text-xs text-base-content/60 tabular-nums">{{ __('Paid') }}: Rp {{ number_format((float) $deal->paid_total, 0, ',', '.') }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-sm text-base-content/50">{{ __('No deals yet.') }}</div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Deal #') }}</th>
                            <th>{{ __('Sponsor') }}</th>
                            <th class="hidden xl:table-cell">{{ __('Doctor') }}</th>
                            <th>{{ __('Level') }}</th>
                            <th>{{ __('Final Price') }}</th>
                            <th class="hidden xl:table-cell">{{ __('Paid') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentDeals as $deal)
                            <tr wire:key="table-deal-{{ $deal->id }}">
                                <td class="font-semibold">
                                    <a href="{{ route('deals.show', $deal) }}" wire:navigate class="link link-primary">{{ $deal->deal_number }}</a>
                                </td>
                                <td>{{ $deal->sponsor->company_name }}</td>
                                <td class="hidden xl:table-cell">{{ $deal->doctor->name }}</td>
                                <td><x-tier-badge :package="$deal->package" /></td>
                                <td class="whitespace-nowrap">Rp {{ number_format((float) $deal->final_price, 0, ',', '.') }}</td>
                                <td class="hidden xl:table-cell whitespace-nowrap">
                                    @if ((float) $deal->paid_total > 0)
                                        Rp {{ number_format((float) $deal->paid_total, 0, ',', '.') }}
                                    @else
                                        <span class="text-base-content/40">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-soft {{ $deal->status === \App\Enums\DealStatus::Finalized ? 'badge-success' : 'badge-ghost' }}">
                                        {{ $deal->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-base-content/50">{{ __('No deals yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
