<section class="w-full">
    @if (! $unlocked)
        {{-- Access-code gate --}}
        <x-access-code-gate
            :description="__('Enter the access code to view the APCN 2027 sponsorship report.')"
            :button-label="__('View report')"
        />
    @else
        @php
            $s = $report['summary'];
            $cards = [
                ['label' => __('Total Committed'), 'value' => \App\Support\Money::formatTotals($s['totalCommitted']), 'sub' => $s['finalizedCount'].' '.__('finalized deals'), 'tone' => 'primary', 'icon' => 'o-banknotes'],
                ['label' => __('Payments Received'), 'value' => \App\Support\Money::formatTotals($s['paidAmount']), 'sub' => __('received from sponsors'), 'tone' => 'success', 'icon' => 'o-check-circle'],
                ['label' => __('Outstanding'), 'value' => \App\Support\Money::formatTotals($s['outstandingAmount']), 'sub' => __('awaiting payment'), 'tone' => 'error', 'icon' => 'o-clock'],
                ['label' => __('Sponsors'), 'value' => $report['sponsorsCount'], 'sub' => $s['dealsCount'].' '.__('deals'), 'tone' => 'info', 'icon' => 'o-building-office-2'],
                ['label' => __('In Progress'), 'value' => $s['draftCount'], 'sub' => __('awaiting finalization'), 'tone' => 'warning', 'icon' => 'o-document-text'],
                ['label' => __('Materials'), 'value' => $s['materialReceived'].' / '.$s['materialTotal'], 'sub' => __('received of all required'), 'tone' => 'primary', 'icon' => 'o-cube'],
            ];
        @endphp

        <div class="space-y-6">
            {{-- Hero --}}
            <div class="bg-gradient-brand rounded-box p-6 text-white shadow-soft-lg">
                <p class="eyebrow text-white/70">{{ __('Sponsorship Report') }}</p>
                <h1 class="text-2xl font-extrabold tracking-tight">{{ __('APCN 2027') }}</h1>
                <p class="mt-1 text-sm text-white/70">{{ __('Generated') }} {{ now()->translatedFormat('d M Y · H:i') }}</p>
            </div>

            {{-- Summary cards --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cards as $card)
                    <div class="card bg-base-100 p-4">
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

            {{-- Sponsors that have dealt --}}
            <x-card>
                <h2 class="text-lg font-extrabold">{{ __('Sponsors') }}</h2>
                <p class="mt-1 text-sm text-base-content/60">{{ __('Companies that have deals. Tap a sponsor to see the detail.') }}</p>

                {{-- Mobile card list --}}
                <div class="mt-4 divide-y divide-base-300 md:hidden">
                    @forelse ($report['sponsors'] as $sponsor)
                        <div wire:key="mobile-sponsor-{{ $sponsor->id }}" class="space-y-2 py-3 first:pt-0 last:pb-0">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('public.report.sponsor', ['token' => $token, 'sponsor' => $sponsor]) }}" class="link link-primary font-bold" wire:navigate>{{ $sponsor->company_name }}</a>
                                <x-tier-badge :package="$sponsor->topPackage()" />
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-xs text-base-content/60">{{ $sponsor->deals_count }} {{ __('Deals') }}</span>
                                <span class="font-bold tabular-nums">{{ $sponsor->dealsValueLabel() }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-base-content/50">{{ __('No sponsors yet.') }}</p>
                    @endforelse
                </div>

                {{-- Desktop table --}}
                <div class="mt-4 hidden overflow-x-auto md:block">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Sponsor') }}</th>
                                <th>{{ __('Level') }}</th>
                                <th class="text-right">{{ __('Deals') }}</th>
                                <th class="text-right">{{ __('Total Value') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['sponsors'] as $sponsor)
                                <tr wire:key="sponsor-{{ $sponsor->id }}">
                                    <td class="font-semibold">
                                        <a href="{{ route('public.report.sponsor', ['token' => $token, 'sponsor' => $sponsor]) }}" class="link link-primary" wire:navigate>{{ $sponsor->company_name }}</a>
                                    </td>
                                    <td><x-tier-badge :package="$sponsor->topPackage()" /></td>
                                    <td class="text-right">{{ $sponsor->deals_count }}</td>
                                    <td class="whitespace-nowrap text-right">{{ $sponsor->dealsValueLabel() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-base-content/50">{{ __('No sponsors yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Committed (finalized) sponsors --}}
            <x-card>
                <h2 class="text-lg font-extrabold">{{ __('Committed Sponsors') }}</h2>
                <p class="mt-1 text-sm text-base-content/60">{{ __('Finalized deals.') }}</p>

                {{-- Mobile card list --}}
                <div class="mt-4 divide-y divide-base-300 md:hidden">
                    @forelse ($report['finalizedDeals'] as $deal)
                        <div wire:key="mobile-fin-{{ $deal->id }}" class="space-y-2 py-3 first:pt-0 last:pb-0">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-base-content/60">{{ $deal->deal_number }}</div>
                                    <a href="{{ route('public.report.sponsor', ['token' => $token, 'sponsor' => $deal->sponsor_id]) }}" class="link link-primary font-bold" wire:navigate>{{ $deal->sponsor->company_name }}</a>
                                </div>
                                <x-tier-badge :package="$deal->package" :name="$deal->packageLabel()" />
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span>{{ __('Committed') }}: <strong class="tabular-nums">{{ $deal->money($deal->final_price) }}</strong></span>
                                <span>{{ __('Paid') }}: <strong class="tabular-nums">{{ $deal->money(($deal->paid_total ?? 0)) }}</strong></span>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-base-content/50">{{ __('No finalized deals yet.') }}</p>
                    @endforelse
                </div>

                {{-- Desktop table --}}
                <div class="mt-4 hidden overflow-x-auto md:block">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Deal #') }}</th>
                                <th>{{ __('Sponsor') }}</th>
                                <th>{{ __('Package') }}</th>
                                <th class="whitespace-nowrap text-right">{{ __('Committed') }}</th>
                                <th class="whitespace-nowrap text-right">{{ __('Paid') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['finalizedDeals'] as $deal)
                                <tr wire:key="fin-{{ $deal->id }}">
                                    <td class="font-semibold">{{ $deal->deal_number }}</td>
                                    <td>
                                        <a href="{{ route('public.report.sponsor', ['token' => $token, 'sponsor' => $deal->sponsor_id]) }}" class="link link-primary" wire:navigate>{{ $deal->sponsor->company_name }}</a>
                                    </td>
                                    <td><x-tier-badge :package="$deal->package" :name="$deal->packageLabel()" /></td>
                                    <td class="whitespace-nowrap text-right">{{ $deal->money($deal->final_price) }}</td>
                                    <td class="whitespace-nowrap text-right">{{ $deal->money(($deal->paid_total ?? 0)) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-base-content/50">{{ __('No finalized deals yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- In progress (draft) sponsors --}}
            <x-card>
                <h2 class="text-lg font-extrabold">{{ __('In Progress') }}</h2>
                <p class="mt-1 text-sm text-base-content/60">{{ __('Deals still being negotiated (awaiting finalization).') }}</p>

                {{-- Mobile card list --}}
                <div class="mt-4 divide-y divide-base-300 md:hidden">
                    @forelse ($report['draftDeals'] as $deal)
                        <div wire:key="mobile-draft-{{ $deal->id }}" class="space-y-2 py-3 first:pt-0 last:pb-0">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-base-content/60">{{ $deal->deal_number }}</div>
                                    <a href="{{ route('public.report.sponsor', ['token' => $token, 'sponsor' => $deal->sponsor_id]) }}" class="link link-primary font-bold" wire:navigate>{{ $deal->sponsor->company_name }}</a>
                                </div>
                                <x-tier-badge :package="$deal->package" :name="$deal->packageLabel()" />
                            </div>
                            <div class="text-end text-sm font-bold tabular-nums">
                                {{ $deal->money($deal->final_price) }}
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-base-content/50">{{ __('No deals in progress.') }}</p>
                    @endforelse
                </div>

                {{-- Desktop table --}}
                <div class="mt-4 hidden overflow-x-auto md:block">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Deal #') }}</th>
                                <th>{{ __('Sponsor') }}</th>
                                <th>{{ __('Package') }}</th>
                                <th class="whitespace-nowrap text-right">{{ __('Value') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['draftDeals'] as $deal)
                                <tr wire:key="draft-{{ $deal->id }}">
                                    <td class="font-semibold">{{ $deal->deal_number }}</td>
                                    <td>
                                        <a href="{{ route('public.report.sponsor', ['token' => $token, 'sponsor' => $deal->sponsor_id]) }}" class="link link-primary" wire:navigate>{{ $deal->sponsor->company_name }}</a>
                                    </td>
                                    <td><x-tier-badge :package="$deal->package" :name="$deal->packageLabel()" /></td>
                                    <td class="whitespace-nowrap text-right">{{ $deal->money($deal->final_price) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-base-content/50">{{ __('No deals in progress.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{-- Tier & item uptake --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 [&>*]:min-w-0">
                <x-card>
                    <h2 class="text-lg font-extrabold">{{ __('Tier Uptake') }}</h2>
                    <div class="mt-4 overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('Package') }}</th>
                                    <th class="hidden sm:table-cell lg:hidden">{{ __('Price') }}</th>
                                    <th>{{ __('Taken') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report['packageUptake'] as $package)
                                    <tr wire:key="pkg-{{ $package->id }}">
                                        <td class="font-semibold">
                                            {{ $package->name }}
                                            <div class="text-xs font-normal text-base-content/60 sm:hidden lg:block">{{ \App\Support\Money::format($package->default_price, 'IDR') }}@if ($package->price_usd !== null) · {{ \App\Support\Money::format($package->price_usd, 'USD') }}@endif</div>
                                        </td>
                                        <td class="hidden whitespace-nowrap sm:table-cell lg:hidden">{{ \App\Support\Money::format($package->default_price, 'IDR') }}@if ($package->price_usd !== null) · {{ \App\Support\Money::format($package->price_usd, 'USD') }}@endif</td>
                                        <td>
                                            <span class="badge badge-soft whitespace-nowrap {{ $package->quota !== null && $package->taken_count >= $package->quota ? 'badge-error' : 'badge-ghost' }}">
                                                {{ $package->taken_count }} / {{ $package->quota ?? '∞' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>

                <x-card>
                    <h2 class="text-lg font-extrabold">{{ __('Limited Items') }}</h2>
                    <div class="mt-4 overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('Item') }}</th>
                                    <th>{{ __('Taken') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($report['itemUptake'] as $item)
                                    <tr wire:key="item-{{ $item->id }}">
                                        <td class="font-semibold">{{ $item->name }}</td>
                                        <td>
                                            <span class="badge badge-soft whitespace-nowrap {{ $item->taken_count >= $item->quota ? 'badge-error' : 'badge-ghost' }}">
                                                {{ $item->taken_count }} / {{ $item->quota }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2" class="text-center text-base-content/50">{{ __('No limited items.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>
        </div>
    @endif
</section>
