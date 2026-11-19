{{--
    Phone number field: numeric keypad on phones, only digits and a leading
    "+" can be typed or pasted (resources/js/phone-input.js). The value is
    stored as "+6281234567890" — validate with App\Rules\PhoneNumber and save
    App\Support\ContactInfo::normalizePhone().

    Usage:  <x-phone-input wire:model="phone" :label="__('Phone / WhatsApp')" />
    Accepts any x-input prop/attribute (label, hint, required, …).
--}}
@php
    $hint = $attributes->get('hint', __('Digits only, e.g. 081234567890 or +6281234567890.'));
    $attributes = $attributes->except('hint');
@endphp

<div x-data="phoneInput" x-on:beforeinput="onBeforeInput($event)">
    <x-input
        type="tel"
        inputmode="tel"
        autocomplete="tel"
        placeholder="081234567890"
        :hint="$hint"
        {{ $attributes }}
    />
</div>
