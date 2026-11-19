<section class="w-full">
    @if (! $unlocked)
        {{-- Access-code gate --}}
        <x-access-code-gate
            :description="__('Enter the access code to view :name\'s sponsorship deals.', ['name' => $doctor->name])"
            :button-label="__('View deals')"
        />
    @else
        <div class="space-y-6">
            <div class="bg-gradient-brand rounded-box p-6 text-white shadow-soft-lg">
                <p class="eyebrow text-white/70">{{ __('Sponsorship deals') }}</p>
                <h1 class="text-2xl font-extrabold tracking-tight">{{ $doctor->name }}</h1>
                <p class="mt-1 text-sm text-white/70">{{ $deals->count() }} {{ __('deal(s)') }}</p>
            </div>

            @forelse ($deals as $deal)
                <details class="collapse-arrow card collapse bg-base-100">
                    <summary class="collapse-title">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-extrabold">{{ $deal->sponsor->company_name }}</span>
                                    <x-tier-badge :package="$deal->package" />
                                </div>
                                <div class="text-xs text-base-content/50">{{ $deal->deal_number }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold">Rp {{ number_format((float) $deal->final_price, 0, ',', '.') }}</span>
                                <span class="badge badge-soft {{ $deal->status === \App\Enums\DealStatus::Finalized ? 'badge-success' : 'badge-ghost' }}">
                                    {{ $deal->status->label() }}
                                </span>
                            </div>
                        </div>
                    </summary>
                    <div class="collapse-content">
                        <x-public-deal-detail :deal="$deal" />
                    </div>
                </details>
            @empty
                <x-card>
                    <p class="text-center text-base-content/50">{{ __('No sponsorship deals yet.') }}</p>
                </x-card>
            @endforelse
        </div>
    @endif
</section>
