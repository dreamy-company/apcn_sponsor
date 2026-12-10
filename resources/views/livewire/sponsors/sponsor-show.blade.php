<section class="w-full">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ $sponsor->company_name }}</h1>
                    <x-tier-badge :package="$topPackage" size="lg" />
                </div>
                <p class="mt-1 text-base-content/60">
                    {{ __('PIC') }}: <span class="font-semibold">{{ $sponsor->pic_name }}</span> · {{ \App\Support\ContactInfo::display($sponsor->pic_contact) }}
                </p>
            </div>
            <x-button :label="__('Back to sponsors')" icon="o-arrow-left" :link="route('sponsors.index')" class="btn-ghost" />
        </div>

        {{-- Stats --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-card>
                <h3 class="eyebrow text-base-content/50">{{ __('Deals') }}</h3>
                <div class="mt-2 text-2xl font-extrabold">{{ $deals->count() }}</div>
            </x-card>
            <x-card>
                <h3 class="eyebrow text-base-content/50">{{ __('Total Value') }}</h3>
                <div class="mt-2 break-words text-xl font-extrabold sm:text-2xl">{{ $totalValue }}</div>
            </x-card>
            <x-card>
                <h3 class="eyebrow text-base-content/50">{{ __('Items Taken') }}</h3>
                <div class="mt-2 text-2xl font-extrabold">{{ $items->count() }}</div>
            </x-card>
            <x-card>
                <h3 class="eyebrow text-base-content/50">{{ __('Assets') }}</h3>
                <div class="mt-2 text-2xl font-extrabold">{{ $assetsCount }}</div>
            </x-card>
        </div>

        {{-- Company details & supporting documents (J4U only, for tracing) --}}
        <x-company-details :sponsor="$sponsor" editable />

        {{-- Sponsor materials: Google Drive folder shared with the sponsor --}}
        <x-card>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-lg font-extrabold">{{ __('Sponsor Materials (Google Drive)') }}</h2>
                    <p class="mt-1 text-sm text-base-content/60">{{ __('Share this folder with the sponsor to collect logos, designs, videos and other documents.') }}</p>
                </div>
                @if (! $editingDrive)
                    <x-button
                        :label="$sponsor->drive_url ? __('Edit link') : __('Add link')"
                        :icon="$sponsor->drive_url ? 'o-pencil' : 'o-plus'"
                        wire:click="editDriveLink"
                        class="btn-soft btn-primary btn-sm"
                    />
                @endif
            </div>

            @if ($editingDrive)
                <form wire:submit="saveDriveLink" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-start">
                    <div class="flex-1">
                        <x-input
                            wire:model="driveUrl"
                            type="url"
                            icon="o-link"
                            :placeholder="__('https://drive.google.com/drive/folders/...')"
                            :hint="__('Leave empty to remove the link.')"
                            autofocus
                        />
                    </div>
                    <div class="flex gap-2">
                        <x-button :label="__('Cancel')" type="button" wire:click="cancelDriveLink" class="btn-ghost" />
                        <x-button :label="__('Save')" type="submit" class="btn-primary" spinner="saveDriveLink" />
                    </div>
                </form>
            @elseif ($sponsor->drive_url)
                <div class="mt-4 flex flex-wrap items-center gap-2 rounded-box bg-base-200 px-3 py-2" x-data="{ copied: false }">
                    <x-icon name="o-folder" class="h-5 w-5 shrink-0 text-primary" />
                    <a href="{{ $sponsor->drive_url }}" target="_blank" rel="noopener noreferrer" class="link link-primary min-w-0 flex-1 truncate text-sm">{{ $sponsor->drive_url }}</a>
                    <button
                        type="button"
                        class="btn btn-ghost btn-xs"
                        x-on:click="navigator.clipboard.writeText(@js($sponsor->drive_url)); copied = true; setTimeout(() => copied = false, 1500)"
                    >
                        <x-icon name="o-clipboard-document" class="h-4 w-4" />
                        <span x-text="copied ? @js(__('Copied')) : @js(__('Copy'))"></span>
                    </button>
                    <a href="{{ $sponsor->drive_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-xs">
                        <x-icon name="o-arrow-top-right-on-square" class="h-4 w-4" /> {{ __('Open') }}
                    </a>
                </div>
            @else
                <p class="mt-4 text-sm text-base-content/50">{{ __('No Google Drive link yet.') }}</p>
            @endif
        </x-card>

        {{-- Deals --}}
        <x-card>
            <h2 class="text-lg font-extrabold">{{ __('Deals') }}</h2>

            {{-- Mobile card list --}}
            <div class="mt-4 divide-y divide-base-300 md:hidden">
                @forelse ($deals as $deal)
                    <div wire:key="mobile-deal-{{ $deal->id }}" class="space-y-2 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('deals.show', $deal) }}" class="link link-primary font-bold" wire:navigate>{{ $deal->deal_number }}</a>
                                <div class="text-xs text-base-content/60">{{ $deal->doctorNames() ?: '—' }}</div>
                            </div>
                            <span class="badge badge-soft shrink-0 {{ $deal->status === \App\Enums\DealStatus::Finalized ? 'badge-success' : 'badge-ghost' }}">
                                {{ $deal->status->label() }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <x-tier-badge :package="$deal->package" :name="$deal->packageLabel()" />
                            <span class="font-bold tabular-nums">{{ $deal->money($deal->final_price) }}</span>
                        </div>
                    </div>
                @empty
                    <div class="py-4 text-center text-sm text-base-content/50">{{ __('No deals yet.') }}</div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Deal #') }}</th>
                            <th>{{ __('Package') }}</th>
                            <th>{{ __('Doctor') }}</th>
                            <th>{{ __('Final Price') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($deals as $deal)
                            <tr wire:key="deal-{{ $deal->id }}">
                                <td class="font-semibold">
                                    <a href="{{ route('deals.show', $deal) }}" class="link link-primary" wire:navigate>{{ $deal->deal_number }}</a>
                                </td>
                                <td><x-tier-badge :package="$deal->package" :name="$deal->packageLabel()" /></td>
                                <td>{{ $deal->doctorNames() ?: '—' }}</td>
                                <td>{{ $deal->money($deal->final_price) }}</td>
                                <td>
                                    <span class="badge badge-soft {{ $deal->status === \App\Enums\DealStatus::Finalized ? 'badge-success' : 'badge-ghost' }}">
                                        {{ $deal->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-base-content/50">{{ __('No deals yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{-- Items across all deals --}}
        <x-card>
            <h2 class="text-lg font-extrabold">{{ __('Items Taken') }}</h2>
            <p class="mt-1 text-sm text-base-content/60">{{ __('Distinct sponsorship items across all of this company\'s deals.') }}</p>

            <div class="mt-3 flex flex-wrap gap-1.5">
                @forelse ($items as $item)
                    <a href="{{ route('catalog.items.show', $item) }}" wire:navigate class="badge badge-soft badge-ghost h-auto min-h-6 py-1 text-start">{{ $item->name }}</a>
                @empty
                    <span class="text-sm text-base-content/50">{{ __('No items taken.') }}</span>
                @endforelse
            </div>
        </x-card>

        {{-- Assets per deal --}}
        <x-card>
            <h2 class="text-lg font-extrabold">{{ __('Assets') }}</h2>
            <p class="mt-1 text-sm text-base-content/60">{{ __('Files attached per deal. Max 50MB each.') }}</p>

            <div class="mt-4 space-y-6">
                @forelse ($deals as $deal)
                    <div wire:key="deal-assets-{{ $deal->id }}" class="rounded-box border border-base-300 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <a href="{{ route('deals.show', $deal) }}" wire:navigate class="font-semibold link link-primary">{{ $deal->deal_number }}</a>
                                @if ($deal->assets->isNotEmpty())
                                    <x-button :label="__('Download all')" icon="o-arrow-down-tray" wire:click="downloadAll({{ $deal->id }})" spinner="downloadAll({{ $deal->id }})" class="btn-outline btn-xs" />
                                @endif
                            </div>
                        </div>

                        @if (auth()->user()->isJ4u())
                            <x-asset-uploader
                                class="mt-3"
                                :model="'dealAssets.'.$deal->id"
                                :names-model="'dealAssetNames.'.$deal->id"
                                :action="'uploadAssets('.$deal->id.')'"
                                :files="$dealAssets[$deal->id] ?? []"
                                compact
                            />
                        @endif

                        <div class="mt-3 space-y-1">
                            @forelse ($deal->assets as $asset)
                                <div wire:key="asset-{{ $asset->id }}" class="flex flex-col gap-2 rounded-box bg-base-200 px-3 py-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                                    <button type="button" wire:click="downloadAsset({{ $asset->id }})" class="link link-primary truncate text-start text-sm font-semibold">{{ $asset->displayName() }}</button>
                                    <div class="flex shrink-0 items-center justify-between gap-2 sm:justify-end">
                                        <span class="text-xs text-base-content/50">{{ $asset->humanSize() }}</span>
                                        <x-button :tooltip-left="__('Download')" :aria-label="__('Download')" icon="o-arrow-down-tray" wire:click="downloadAsset({{ $asset->id }})" class="btn-ghost btn-xs btn-square" />
                                        @if (auth()->user()->isJ4u())
                                            <x-button :tooltip-left="__('Remove')" :aria-label="__('Remove')"
                                                icon="o-trash"
                                                wire:click="askReason('deleteAsset', {{ $asset->id }})"
                                                class="btn-ghost btn-xs btn-square text-error"
                                            />
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-base-content/50">{{ __('No assets for this deal.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <p class="text-base-content/50">{{ __('No deals to attach assets to.') }}</p>
                @endforelse
            </div>
        </x-card>

        {{-- Notes about the company (e.g. Dokter A gave sponsor X, Dokter B supports Y) --}}
        <x-card>
            <h2 class="text-lg font-extrabold">{{ __('Notes') }}</h2>
            <p class="mt-1 text-sm text-base-content/60">{{ __('Information, communication and remarks about this company. Notes cannot be edited or deleted.') }}</p>

            <livewire:notes.notes-panel :notable="$sponsor" section="general" :key="'sponsor-notes-'.$sponsor->id" />
        </x-card>

        {{-- Activity log: the sponsor's own entries and those of all its deals --}}
        <x-card>
            <h2 class="text-lg font-extrabold">{{ __('Activity Log') }}</h2>
            <p class="mt-1 text-sm text-base-content/60">{{ __('Every change to this company and its deals: who, when and why.') }}</p>

            <x-activity-timeline :logs="$activityLogs" :show-deal="true" />
        </x-card>
    </div>

    <x-reason-modal :prompt="$this->reasonPrompt()" />
</section>
