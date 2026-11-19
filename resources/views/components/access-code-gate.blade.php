{{--
    Access-code card shown by the public pages until they are unlocked
    (App\Support\PublicAccess). Submits `action` with the code bound to `model`.

    <x-access-code-gate :description="__('…')" :button-label="__('View report')" />
--}}
@props([
    'description',
    'buttonLabel',
    'title' => null,
    'action' => 'unlock',
    'model' => 'code',
])

<div class="mx-auto max-w-md">
    <x-card>
        <div class="text-center">
            <div class="mx-auto mb-3 flex size-12 items-center justify-center rounded-full bg-primary-soft text-primary" aria-hidden="true">
                <x-icon name="o-lock-closed" class="size-6" />
            </div>
            <h1 class="text-xl font-extrabold tracking-tight">{{ $title ?? __('Enter access code') }}</h1>
            <p class="mt-1 text-base-content/60">{{ $description }}</p>
        </div>

        <form wire:submit="{{ $action }}" class="mt-5 space-y-4">
            <x-input
                wire:model="{{ $model }}"
                :label="__('Access code')"
                icon="o-key"
                autocomplete="off"
                autofocus
            />
            <x-button :label="$buttonLabel" type="submit" class="btn-primary w-full" :spinner="$action" />
        </form>
    </x-card>
</div>
