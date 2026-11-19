{{--
    Modal on a native <dialog> (daisyUI `modal`). Behaviour: resources/js/overlays.js.

    Open/close, pick one:
      • wire:model="showX"            — entangled Livewire property (add .live to sync per change)
      • id="delete-deal"              — window events from anywhere:
            Livewire:  $this->dispatch('open-overlay', id: 'delete-deal')  /  'close-overlay'
            Alpine:    $dispatch('open-overlay', { id: 'delete-deal' })
            close-overlay without an id closes every open overlay.
      • :open="true"                  — start open (client-only state)

    Props
      title, description  heading + aria-labelledby / aria-describedby
      size                 sm | md | lg | xl | full
      backdrop             'close' (click outside closes) | 'static'
      escape               false keeps Escape from closing it
      close-button         false hides the × button
      form="save"          wraps body + footer in <form wire:submit="save">; use type="submit" in the footer
      loading="save"       covers the panel while these wire:targets run (true = any request)
      alert                role="alertdialog" (confirmations)
      icon, icon-class     Heroicon in a tinted circle beside the title (e.g. icon="o-exclamation-triangle")

    Slots: header (replaces title/description), default body (scrolls), footer.
    Events on the dialog (bubble): overlay-opened, overlay-closed — e.g. x-on:overlay-closed="$wire.resetForm()".

    The dialog keeps wire:ignore.self: a Livewire morph would otherwise strip the
    `open` attribute that showModal() sets. Its content still re-renders.
    Give it an `id` (or wire:model) so ids stay stable across re-renders.
--}}
@props([
    'id' => null,
    'title' => null,
    'description' => null,
    'size' => 'md',
    'backdrop' => 'close',
    'escape' => true,
    'closeButton' => true,
    'open' => false,
    'form' => null,
    'loading' => null,
    'alert' => false,
    'icon' => null,
    'iconClass' => 'bg-primary/15 text-primary',
    'placement' => 'middle',
    'boxClass' => null,
    'header' => null,
    'footer' => null,
])

@php
    $model = $attributes->wire('model');
    $modelName = $model->value();

    $id ??= 'overlay-'.($modelName
        ? \Illuminate\Support\Str::slug($modelName)
        : substr(md5($title.'|'.$description.'|'.$size.'|'.$placement), 0, 10));

    $titleId = $id.'-title';
    $descriptionId = $id.'-description';
    $hasTitle = filled($title);
    $hasDescription = filled($description);

    $state = $modelName
        ? '$wire.entangle('.\Illuminate\Support\Js::from($modelName).', '.($model->hasModifier('live') ? 'true' : 'false').')'
        : ($open ? 'true' : 'false');

    $options = '{ id: '.\Illuminate\Support\Js::from($id)
        .', open: '.$state
        .', backdrop: '.\Illuminate\Support\Js::from($backdrop === 'static' ? 'static' : 'close')
        .', escape: '.($escape ? 'true' : 'false').' }';

    $placementClass = match ($placement) {
        'top' => 'modal-top',
        'bottom' => 'modal-bottom',
        'start' => 'modal-start',
        'end' => 'modal-end',
        default => 'modal-middle',
    };

    $sizeClass = $placement !== 'middle' ? '' : match ($size) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-3xl',
        'xl' => 'max-w-5xl',
        'full' => 'max-w-[calc(100vw-2rem)]',
        default => 'max-w-lg',
    };

    $loadingTarget = is_string($loading) && $loading !== '' ? $loading : null;
    $showLoading = $loading === true || $loadingTarget !== null;
@endphp

<dialog
    wire:ignore.self
    id="{{ $id }}"
    x-data="overlay({{ $options }})"
    x-on:open-overlay.window="handleOpen($event)"
    x-on:close-overlay.window="handleClose($event)"
    x-on:cancel.self="onCancel($event)"
    x-on:close.self="onNativeClose()"
    @if ($alert) role="alertdialog" @endif
    @if ($hasTitle) aria-labelledby="{{ $titleId }}" @endif
    @if ($hasDescription) aria-describedby="{{ $descriptionId }}" @endif
    {{ $attributes->whereDoesntStartWith('wire:model')->class(['modal', $placementClass]) }}
>
    <div
        x-ref="panel"
        tabindex="-1"
        data-overlay-panel
        @if ($loadingTarget) wire:loading.attr="aria-busy" wire:target="{{ $loadingTarget }}" @elseif ($showLoading) wire:loading.attr="aria-busy" @endif
        @class([
            'modal-box relative flex flex-col gap-0 overflow-hidden p-0 focus:outline-none',
            'max-h-[calc(100dvh-4rem)]' => $placement === 'middle',
            $sizeClass,
            $boxClass,
        ])
    >
        @if ($header || $hasTitle || $hasDescription || $closeButton)
            <div class="flex shrink-0 items-start gap-4 px-6 pt-5 pb-3">
                @if ($icon && ! $header)
                    <div @class(['flex size-10 shrink-0 items-center justify-center rounded-full', $iconClass]) aria-hidden="true">
                        <x-icon :name="$icon" class="h-5 w-5" />
                    </div>
                @endif
                <div @class(['min-w-0 flex-1', 'pt-1.5' => $icon && ! $header])>
                    @if ($header)
                        {{ $header }}
                    @else
                        @if ($hasTitle)
                            <h2 id="{{ $titleId }}" class="text-lg font-extrabold leading-snug">{{ $title }}</h2>
                        @endif
                        @if ($hasDescription)
                            <p id="{{ $descriptionId }}" class="mt-1 text-sm text-base-content/60">{{ $description }}</p>
                        @endif
                    @endif
                </div>

                @if ($closeButton)
                    <button
                        type="button"
                        class="btn btn-ghost btn-sm btn-circle -me-2 -mt-1 shrink-0"
                        x-on:click="close()"
                        aria-label="{{ __('Close') }}"
                        data-overlay-close
                    >
                        <x-icon name="o-x-mark" class="h-5 w-5" />
                    </button>
                @endif
            </div>
        @endif

        @if ($form)
            <form wire:submit="{{ $form }}" class="flex min-h-0 flex-1 flex-col">
        @endif

        @if ($slot->isNotEmpty())
            <div x-ref="body" class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-6 py-3" data-overlay-body>
                {{ $slot }}
            </div>
        @endif

        @if ($footer)
            <div {{ $footer->attributes->class(['flex shrink-0 flex-wrap items-center justify-end gap-2 border-t border-base-content/10 px-6 py-4']) }} data-overlay-footer>
                {{ $footer }}
            </div>
        @endif

        @if ($form)
            </form>
        @endif

        @if ($showLoading)
            <div
                @if ($loadingTarget) wire:loading.flex wire:target="{{ $loadingTarget }}" @else wire:loading.flex @endif
                class="absolute inset-0 z-10 items-center justify-center bg-base-100/70"
                role="status"
                data-overlay-loading
            >
                <span class="loading loading-spinner loading-md text-primary" aria-hidden="true"></span>
                <span class="sr-only">{{ __('Loading…') }}</span>
            </div>
        @endif
    </div>

    {{-- Click target behind the panel; not focusable — Escape and × cover keyboard users. --}}
    <div class="modal-backdrop" x-on:click="onBackdrop()" aria-hidden="true" data-overlay-backdrop></div>
</dialog>
