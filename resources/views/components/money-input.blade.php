{{--
    IDR money input. Shows "1.086.000.000" while the Livewire property receives
    the plain number "1086000000" (logic: resources/js/money-input.js).

    Usage:  <x-money-input wire:model="finalPrice" :label="__('Final Price (IDR)')" />
    Accepts wire:model or wire:model.live, plus any x-input prop/attribute
    (label, hint, placeholder, required, class, …). Errors are shown for the
    bound property, exactly like a regular x-input.
--}}
@php
    $model = $attributes->wire('model')->value();
    $live = $attributes->wire('model')->hasModifier('live');

    // Mary renders the field title as a <legend> and wraps the input in a
    // <label> holding only the "Rp" prefix, so screen readers would announce
    // "Rp Rp". Name the input after its label unless an aria-label is given.
    // (Blade only forwards a bag inside a component tag when it is literally
    // named $attributes, hence the reassignment.)
    $attributes = $attributes->whereDoesntStartWith('wire:model');

    if (! $attributes->has('aria-label') && filled($attributes->get('label'))) {
        $attributes = $attributes->merge(['aria-label' => $attributes->get('label')]);
    }
@endphp

<div x-data="moneyInput(@js($model), @js($live))">
    <x-input
        prefix="Rp"
        inputmode="decimal"
        autocomplete="off"
        :id="'money-'.\Illuminate\Support\Str::slug($model)"
        :error-field="$model"
        x-bind:value="display"
        x-on:input="onInput($event)"
        {{ $attributes }}
    />
</div>
