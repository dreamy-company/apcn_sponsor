{{--
    Menu item for <x-ui.dropdown>. A link when `href` is set, otherwise a button;
    pass wire:click / x-on:click for the action. A disabled item keeps its
    place but is announced as disabled, skipped by the arrow keys and never
    fires its action. Add `keep-open` to leave the menu open after clicking.
--}}
@props([
    'label' => null,
    'icon' => null,
    'href' => null,
    'disabled' => false,
    'danger' => false,
    'keepOpen' => false,
])

@php
    // A disabled item must not fire anything it was given.
    $attributes = $disabled
        ? $attributes->filter(fn ($value, $key) => ! preg_match('/^(wire:click|x-on:click|@click|href)/', $key))
        : $attributes;

    $classes = ['flex w-full items-center gap-2', 'text-error' => $danger && ! $disabled];
@endphp

<li role="none" @class(['menu-disabled' => $disabled])>
    @if ($href && ! $disabled)
        <a role="menuitem" tabindex="-1" href="{{ $href }}" @if ($keepOpen) data-keep-open @endif {{ $attributes->class($classes) }}>
            @if ($icon)<x-icon :name="$icon" class="h-4 w-4 shrink-0" />@endif
            <span class="flex-1">{{ $label ?? $slot }}</span>
        </a>
    @else
        <button
            type="button"
            role="menuitem"
            tabindex="-1"
            @if ($disabled) aria-disabled="true" @endif
            @if ($keepOpen) data-keep-open @endif
            {{ $attributes->class($classes) }}
        >
            @if ($icon)<x-icon :name="$icon" class="h-4 w-4 shrink-0" />@endif
            <span class="flex-1 text-start">{{ $label ?? $slot }}</span>
        </button>
    @endif
</li>
