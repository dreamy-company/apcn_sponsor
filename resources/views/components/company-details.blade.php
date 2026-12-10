@props(['sponsor', 'editable' => false])

{{--
    Company details + supporting documents of a sponsor (J4U only, for tracing).
    The host Livewire component provides downloadDocument(id); when editable,
    also uploadDocument() (documentUpload/documentType/documentName) and the
    'deleteDocument' reason action.
--}}
<x-card {{ $attributes }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-extrabold">{{ __('Company Details') }}</h2>
            @unless ($editable)
                <p class="mt-1 text-sm text-base-content/60">{{ $sponsor->company_name }}</p>
            @endunless
        </div>
        @if ($editable)
            <x-button :label="__('Edit details')" icon="o-pencil" :link="route('sponsors.company', $sponsor)" class="btn-soft btn-primary btn-sm" />
        @else
            <x-button :label="__('Open sponsor')" icon="o-arrow-top-right-on-square" :link="route('sponsors.show', $sponsor)" class="btn-ghost btn-sm" />
        @endif
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div>
            <span class="eyebrow text-base-content/50">{{ __('Legal name') }}</span>
            <div class="mt-1 text-sm font-semibold">{{ $sponsor->legal_name ?? '—' }}</div>
        </div>
        <div>
            <span class="eyebrow text-base-content/50">{{ __('NPWP') }}</span>
            <div class="mt-1 text-sm">{{ $sponsor->npwp ?? '—' }}</div>
        </div>
        <div>
            <span class="eyebrow text-base-content/50">{{ __('Address') }}</span>
            <div class="mt-1 whitespace-pre-line text-sm">{{ $sponsor->address ?? '—' }}</div>
        </div>
        <div>
            <span class="eyebrow text-base-content/50">{{ __('Billing address') }}</span>
            <div class="mt-1 whitespace-pre-line text-sm">{{ $sponsor->billing_address ?? '—' }}</div>
        </div>
        <div>
            <span class="eyebrow text-base-content/50">{{ __('Emails') }}</span>
            <ul class="mt-1 space-y-0.5 text-sm">
                @forelse ($sponsor->emails as $email)
                    <li class="break-all"><a href="mailto:{{ $email->email }}" class="link link-primary">{{ $email->email }}</a>@if ($email->label) <span class="text-base-content/50">· {{ $email->label }}</span>@endif</li>
                @empty
                    <li class="text-base-content/50">—</li>
                @endforelse
            </ul>
        </div>
        <div>
            <span class="eyebrow text-base-content/50">{{ __('Contact persons') }}</span>
            <ul class="mt-1 space-y-1 text-sm">
                @forelse ($sponsor->contacts as $contact)
                    <li>
                        <span class="font-semibold">{{ $contact->name }}</span>@if ($contact->position) <span class="text-base-content/50">· {{ $contact->position }}</span>@endif
                        <div class="text-xs text-base-content/60">{{ collect([$contact->phone, $contact->email])->filter()->implode(' · ') }}</div>
                    </li>
                @empty
                    <li class="text-base-content/50">—</li>
                @endforelse
            </ul>
        </div>
        @if ($sponsor->company_notes)
            <div class="sm:col-span-2">
                <span class="eyebrow text-base-content/50">{{ __('Notes') }}</span>
                <div class="mt-1 whitespace-pre-line text-sm">{{ $sponsor->company_notes }}</div>
            </div>
        @endif
    </div>

    <h3 class="mt-6 font-extrabold">{{ __('Supporting Documents') }}</h3>
    <ul class="mt-2 divide-y divide-base-300">
        @forelse ($sponsor->documents as $document)
            <li wire:key="sponsor-doc-{{ $document->id }}" class="flex flex-wrap items-center gap-2 py-2 text-sm">
                <button type="button" wire:click="downloadDocument({{ $document->id }})" class="link link-primary inline-flex min-w-0 items-center gap-1">
                    <x-icon name="o-paper-clip" class="h-4 w-4 shrink-0" /> <span class="truncate">{{ $document->displayName() }}</span>
                </button>
                <span class="badge badge-soft badge-sm">{{ $document->type->label() }}</span>
                <span class="text-xs text-base-content/50">{{ $document->humanSize() }} · {{ $document->created_at?->translatedFormat('d M Y') }}</span>
                @if ($editable)
                    <x-button :tooltip-left="__('Remove')" :aria-label="__('Remove')" icon="o-trash" wire:click="askReason('deleteDocument', {{ $document->id }})" class="btn-ghost btn-xs btn-square ms-auto text-error" />
                @endif
            </li>
        @empty
            <li class="py-2 text-sm text-base-content/50">{{ __('No documents yet.') }}</li>
        @endforelse
    </ul>

    @if ($editable)
        <form wire:submit="uploadDocument" class="mt-4 grid items-start gap-3 rounded-box bg-base-200 p-3 md:grid-cols-[1fr_13rem_1fr_auto]">
            <div>
                <input
                    type="file"
                    wire:model="documentUpload"
                    accept="{{ \App\Models\SponsorDocument::acceptAttribute() }}"
                    class="file-input file-input-bordered file-input-sm w-full"
                    aria-label="{{ __('Choose document') }}"
                />
                @error('documentUpload') <div class="mt-1 text-xs text-error">{{ $message }}</div> @enderror
            </div>
            <x-select wire:model="documentType" :options="\App\Enums\SponsorDocumentType::options()" option-value="id" option-label="name" class="select-sm" :aria-label="__('Document type')" />
            <x-input wire:model="documentName" :placeholder="__('Document name (optional)')" class="input-sm" :aria-label="__('Document name')" />
            <x-button :label="__('Upload')" icon="o-arrow-up-tray" type="submit" class="btn-primary btn-sm" spinner="uploadDocument, documentUpload" />
        </form>
        <p class="mt-1 text-xs text-base-content/50">{{ __('Letter of Agreement and other supporting documents. PDF, Word, Excel or images, max 50MB.') }}</p>
    @endif
</x-card>
