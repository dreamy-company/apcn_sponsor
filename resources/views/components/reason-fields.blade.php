@props(['required' => true])

{{-- Reason / source / channel inputs bound to WithActivityReason. --}}
<div class="space-y-4">
    <x-textarea
        :label="__('Reason / remarks')"
        wire:model="reason"
        :placeholder="__('e.g. Sponsor asked to change the agreement')"
        rows="3"
        :required="$required"
    />
    <div class="grid gap-4 sm:grid-cols-2">
        <x-input :label="__('Source (who said it)')" wire:model="reasonSource" :placeholder="__('e.g. Dr. Oriza')" />
        <x-select
            :label="__('Channel')"
            wire:model="reasonChannel"
            :options="\App\Enums\NoteChannel::options()"
            option-value="id"
            option-label="name"
            :placeholder="__('—')"
        />
    </div>
</div>
