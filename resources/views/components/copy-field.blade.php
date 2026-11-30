{{--
    A text field with a copy-to-clipboard button.

    Read-only:  <x-copy-field :label="__('Report link')" :value="$url" :copy-label="__('Copy link')" />
    Editable:   <x-copy-field :label="__('Access code')" wire:model="accessCode" placeholder="…" />
    Button:     <x-copy-field :value="$url" :copy-label="__('Copy link')" button-only />  (e.g. in a table)

    The button copies whatever the input currently holds, so values are never
    embedded in JavaScript. Falls back to execCommand('copy') where the async
    Clipboard API is unavailable (plain-HTTP origins). Omit `copy-label` for an
    icon-only button. In editable mode the bound property's error is shown.
--}}
@props([
    'label' => null,
    'value' => null,
    'copyLabel' => null,
    'placeholder' => null,
    'buttonOnly' => false,
])

@php
    $model = $attributes->wire('model')->value();
    $id = 'copy-'.md5($model ?? (string) $value.$label);
    $copiedText = __('Copied!');
@endphp

<div
    x-data="{
        copied: false,
        async copy() {
            const input = this.$refs.input;
            try {
                await navigator.clipboard.writeText(input.value);
            } catch (e) {
                input.select();
                document.execCommand('copy');
                input.setSelectionRange(input.value.length, input.value.length);
            }
            this.copied = true;
            setTimeout(() => this.copied = false, 1500);
        },
    }"
    {{ $attributes->whereDoesntStartWith('wire:model') }}
>
    @if ($buttonOnly)
        {{-- Off-screen source for the execCommand fallback. --}}
        <input x-ref="input" type="text" value="{{ $value }}" readonly tabindex="-1" aria-hidden="true" class="sr-only" />
        <button type="button" x-on:click="copy()" class="btn btn-soft btn-primary btn-xs">
            <x-icon name="o-link" class="h-3.5 w-3.5" />
            <span x-show="!copied">{{ $copyLabel ?? __('Copy') }}</span>
            <span x-show="copied" x-cloak>{{ $copiedText }}</span>
        </button>
    @else
    @if ($label)
        <label for="{{ $id }}" class="fieldset-legend mb-0.5">{{ $label }}</label>
    @endif

    <div class="flex items-stretch rounded-box border border-base-300 bg-base-100">
        <input
            id="{{ $id }}"
            x-ref="input"
            type="text"
            class="w-full min-w-0 bg-transparent p-3 text-sm outline-none"
            @if ($model)
                {{ $attributes->whereStartsWith('wire:model') }}
            @else
                value="{{ $value }}"
                readonly
            @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        />
        <button
            type="button"
            x-on:click="copy()"
            class="flex shrink-0 cursor-pointer items-center gap-1.5 border-s border-base-300 px-3 text-sm font-semibold sm:px-4"
            aria-label="{{ $copyLabel ?? __('Copy') }}{{ $label ? ': '.$label : '' }}"
        >
            <span x-show="!copied" class="flex items-center gap-1.5">
                <x-icon name="o-document-duplicate" class="h-4 w-4" />
                @if ($copyLabel) <span>{{ $copyLabel }}</span> @endif
            </span>
            <span x-show="copied" x-cloak class="flex items-center gap-1.5 text-success">
                <x-icon name="s-check" class="h-4 w-4" />
                @if ($copyLabel) <span>{{ $copiedText }}</span> @endif
            </span>
        </button>
    </div>
    @endif

    {{-- Announce the copy for screen readers. --}}
    <span class="sr-only" aria-live="polite" x-text="copied ? @js($copiedText) : ''"></span>

    @if ($model)
        @error($model)
            <div class="mt-1 text-xs text-error">{{ $message }}</div>
        @enderror
    @endif
</div>
