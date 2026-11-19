{{--
    Drawer: an <x-ui.modal> docked to an edge (daisyUI modal-start/-end/-top/-bottom),
    so it shares the modal's focus handling, Escape, backdrop, scroll lock,
    events (open-overlay / close-overlay, overlay-opened / overlay-closed) and
    wire:model support. Nested overlays (a modal opened from a drawer) stack in
    the browser's top layer; Escape closes the topmost one only.

    <x-ui.drawer id="deal-filters" position="right" size="md" :title="__('Filters')">
        …
        <x-slot:footer> … </x-slot:footer>
    </x-ui.drawer>

    position  right (default) | left | top | bottom
    size      left/right: width  — sm 20rem | md 24rem | lg 32rem | xl 48rem | full (always full width on phones)
              top/bottom: height — sm 33vh | md 50vh | lg 75vh | xl 90vh | full
    Other props and slots: see <x-ui.modal> (form, loading, backdrop, escape, close-button, header, footer).
--}}
@props([
    'position' => 'right',
    'size' => 'md',
    'boxClass' => null,
    'header' => null,
    'footer' => null,
])

@php
    $horizontal = in_array($position, ['left', 'right'], true);

    $placement = match ($position) {
        'left' => 'start',
        'top' => 'top',
        'bottom' => 'bottom',
        default => 'end',
    };

    $dimension = $horizontal
        ? match ($size) {
            'sm' => 'w-full sm:w-80',
            'lg' => 'w-full sm:w-[32rem]',
            'xl' => 'w-full lg:w-[48rem]',
            'full' => 'w-full',
            default => 'w-full sm:w-96',
        }
        : match ($size) {
            'sm' => 'max-h-[33dvh]',
            'lg' => 'max-h-[75dvh]',
            'xl' => 'max-h-[90dvh]',
            'full' => 'h-dvh max-h-dvh',
            default => 'max-h-[50dvh]',
        };

    $box = trim(($horizontal ? 'h-dvh max-h-dvh max-w-full ' : 'w-full max-w-none ').$dimension.' '.$boxClass);
@endphp

<x-ui.modal :placement="$placement" :box-class="$box" {{ $attributes->merge(['data-drawer' => $position]) }}>
    @if ($header)
        <x-slot:header>{{ $header }}</x-slot:header>
    @endif

    {{ $slot }}

    @if ($footer)
        <x-slot:footer>{{ $footer }}</x-slot:footer>
    @endif
</x-ui.modal>
