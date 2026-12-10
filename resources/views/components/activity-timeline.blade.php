@props(['logs', 'showDeal' => false])

{{-- Ledger timeline: who, when, what changed, and why (reason + source). --}}
<div class="mt-4 space-y-4">
    @forelse ($logs as $log)
        <div wire:key="log-{{ $log->id }}" class="flex gap-3">
            <div @class([
                'mt-1.5 size-2 shrink-0 rounded-full',
                'bg-info' => $log->action === 'note.added',
                'bg-base-300' => $log->action !== 'note.added',
            ])></div>
            <div class="min-w-0 flex-1">
                <div class="text-sm">
                    <span class="font-semibold">{{ $log->user?->name ?? __('System') }}</span>
                    <span class="text-base-content/60">— {{ $log->label() }}</span>
                    @if ($showDeal && $log->deal)
                        <a href="{{ route('deals.show', $log->deal) }}" wire:navigate class="link link-primary text-xs">{{ $log->deal->deal_number }}</a>
                    @endif
                </div>
                <div class="text-xs text-base-content/50">
                    {{ \App\Support\BusinessTime::format($log->created_at) }}
                    · {{ __($log->section()->label()) }}
                </div>

                @if ($log->reason !== null)
                    <blockquote class="mt-1.5 border-s-2 border-base-300 ps-2 text-sm break-words whitespace-pre-line text-base-content/80">{{ $log->reason }}@if ($source = $log->sourceLabel())<span class="block text-xs text-base-content/50">— {{ $source }}</span>@endif</blockquote>
                @endif

                @if (is_array($log->details) && $log->action !== 'note.added')
                    @foreach ($log->details as $field => $change)
                        @if (is_array($change) && array_key_exists('old', $change) && array_key_exists('new', $change))
                            @php
                                $fmt = fn ($v) => is_array($v) ? ($v === [] ? '—' : implode(', ', $v)) : (($v === null || $v === '') ? '—' : (string) $v);
                            @endphp
                            <div class="mt-1 text-xs break-words text-base-content/50">
                                {{ __(str_replace('_', ' ', (string) $field)) }}: {{ $fmt($change['old']) }} → {{ $fmt($change['new']) }}
                            </div>
                        @endif
                    @endforeach
                @endif
            </div>
        </div>
    @empty
        <p class="text-base-content/50">{{ __('No activity recorded yet.') }}</p>
    @endforelse
</div>
