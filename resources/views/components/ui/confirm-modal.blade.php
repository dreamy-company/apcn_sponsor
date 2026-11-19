{{--
    Confirmation dialog (role="alertdialog"). Focus starts on Cancel, the least
    destructive choice; the confirm button runs a Livewire action and the panel
    shows a spinner until it returns. The action decides when to close:
        $this->dispatch('close-overlay', id: 'delete-sponsor');   // or set the wire:model property to false

    <x-ui.confirm-modal
        id="delete-sponsor"
        :title="__('Delete sponsor?')"
        :description="__('This cannot be undone.')"
        action="delete({{ $sponsor->id }})"
        :confirm-label="__('Delete')"
    />

    tone  error (default) | warning | primary — colours the icon and confirm button
    icon  any Heroicon name; default per tone
    The default slot adds extra body content under the heading.
--}}
@props([
    'action',
    'confirmLabel' => null,
    'cancelLabel' => null,
    'tone' => 'error',
    'icon' => null,
])

@php
    $tone = in_array($tone, ['error', 'warning', 'primary'], true) ? $tone : 'error';
    $icon ??= $tone === 'primary' ? 'o-question-mark-circle' : 'o-exclamation-triangle';
    $target = \Illuminate\Support\Str::before($action, '(');

    // Literal class names so Tailwind/daisyUI generate them.
    [$iconClass, $buttonClass] = match ($tone) {
        'warning' => ['bg-warning/15 text-warning', 'btn-warning'],
        'primary' => ['bg-primary/15 text-primary', 'btn-primary'],
        default => ['bg-error/15 text-error', 'btn-error'],
    };
@endphp

<x-ui.modal size="sm" alert :icon="$icon" :icon-class="$iconClass" :loading="$target" {{ $attributes }}>
    {{ $slot }}

    <x-slot:footer>
        <button type="button" class="btn btn-ghost" x-on:click="close()" data-autofocus data-confirm-cancel>
            {{ $cancelLabel ?? __('Cancel') }}
        </button>
        <button
            type="button"
            class="btn {{ $buttonClass }}"
            wire:click="{{ $action }}"
            wire:loading.attr="disabled"
            wire:target="{{ $target }}"
            data-confirm-action
        >
            {{ $confirmLabel ?? __('Confirm') }}
        </button>
    </x-slot:footer>
</x-ui.modal>
