<div class="mt-4 rounded-box border border-base-300 bg-base-200/40 p-3" data-notes-panel="{{ $section }}">
    <div class="flex items-center gap-2">
        <x-icon name="o-chat-bubble-left-ellipsis" class="size-4 text-base-content/50" />
        <span class="text-sm font-semibold">{{ __('Notes') }}</span>
        @if ($total > 0)
            <span class="badge badge-soft badge-ghost badge-sm">{{ $total }}</span>
        @endif

        @unless ($showForm)
            <x-button :label="__('Add note')" icon="o-plus" wire:click="$set('showForm', true)" class="btn-ghost btn-xs ms-auto" />
        @endunless
    </div>

    @if ($showForm)
        <form wire:submit="save" class="mt-3 space-y-3">
            <x-textarea
                wire:model="body"
                :placeholder="__('e.g. Dr. Oriza: the sponsor wants to change the agreement')"
                rows="3"
                required
            />
            @if ($all)
                <x-select wire:model="newSection" :options="$sections" option-value="id" option-label="name" :label="__('Section')" />
            @endif
            <div class="grid gap-3 sm:grid-cols-2">
                <x-input wire:model="sourcePerson" :placeholder="__('Source (who said it), e.g. Dr. Oriza')" />
                <x-select wire:model="channel" :options="$channels" option-value="id" option-label="name" :placeholder="__('Channel')" />
            </div>
            <div class="flex justify-end gap-2">
                <x-button :label="__('Cancel')" type="button" class="btn-ghost btn-sm" wire:click="cancel" />
                <x-button :label="__('Save note')" type="submit" class="btn-primary btn-sm" spinner="save" />
            </div>
        </form>
    @endif

    @if ($notes->isNotEmpty())
        <ul class="mt-3 space-y-3">
            @foreach ($notes as $note)
                <li wire:key="note-{{ $note->id }}" class="text-sm">
                    <p class="whitespace-pre-line break-words">{{ $note->body }}</p>
                    <p class="mt-0.5 text-xs text-base-content/50">
                        @if ($all)
                            <span class="badge badge-soft badge-ghost badge-xs">{{ __($note->section->label()) }}</span>
                        @endif
                        {{ $note->user?->name ?? __('System') }}
                        · {{ \App\Support\BusinessTime::format($note->created_at) }}
                        @if ($source = $note->sourceLabel())
                            · {{ $source }}
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>

        @if ($total > \App\Livewire\Notes\NotesPanel::PREVIEW)
            <button type="button" class="link link-primary mt-2 text-xs" wire:click="$toggle('showAll')">
                {{ $showAll ? __('Show less') : __('Show all :count notes', ['count' => $total]) }}
            </button>
        @endif
    @elseif (! $showForm)
        <p class="mt-2 text-xs text-base-content/50">{{ __('No notes yet.') }}</p>
    @endif
</div>
