@props(['deal'])

{{-- Deal list: note count + latest note; opens the deal's notes modal. --}}
<button
    type="button"
    wire:click="openNotes({{ $deal->id }})"
    class="group flex w-full min-w-0 items-start gap-1.5 text-start text-sm"
    aria-label="{{ __('Notes for :number', ['number' => $deal->deal_number]) }}"
>
    <x-icon name="o-chat-bubble-left-ellipsis" class="mt-0.5 size-4 shrink-0 text-base-content/50 group-hover:text-primary" />
    @if ($deal->notes_count > 0)
        <span class="min-w-0">
            <span class="badge badge-soft badge-info badge-xs">{{ $deal->notes_count }}</span>
            <span class="line-clamp-2 break-words text-xs text-base-content/70 group-hover:text-base-content">{{ $deal->latestNote?->body }}</span>
        </span>
    @else
        <span class="text-xs text-base-content/50 group-hover:text-primary">{{ __('Add note') }}</span>
    @endif
</button>
