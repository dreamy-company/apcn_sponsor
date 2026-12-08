@props(['prompt' => ''])

{{-- "Why?" modal for justified changes (WithActivityReason). --}}
<x-modal
    wire:model="showReasonModal"
    x-on:close="$wire.cancelReason()"
    :title="__('Reason for change')"
    box-class="max-w-lg"
>
    @if ($prompt !== '')
        <p class="mb-4 text-sm text-base-content/70">{{ $prompt }}</p>
    @endif

    <x-reason-fields />

    <div class="mt-6 flex justify-end gap-2">
        <x-button :label="__('Cancel')" type="button" class="btn-ghost" wire:click="cancelReason" />
        <x-button :label="__('Confirm')" type="button" class="btn-primary" wire:click="confirmReason" spinner="confirmReason" />
    </div>
</x-modal>
