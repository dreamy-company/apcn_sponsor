<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ __('Doctors') }}</h1>
                <p class="mt-1 text-base-content/60">{{ __('Initiators who bring in sponsors. Each has a public read-only link.') }}</p>
            </div>
            <x-button :label="__('New Doctor')" icon="o-plus" :link="route('doctors.create')" class="btn-primary" />
        </div>

        {{-- Global public access code --}}
        <x-card>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex-1">
                    <h2 class="text-lg font-extrabold">{{ __('Public access code') }}</h2>
                    <p class="mt-1 text-sm text-base-content/60">{{ __('A single code doctors enter to open any shared link.') }}</p>
                </div>
                <form wire:submit="saveAccessCode" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <x-input wire:model="accessCode" :label="__('Code')" icon="o-key" class="w-full sm:w-48" />
                    <x-button :label="__('Save')" type="submit" class="btn-primary w-full sm:w-auto" spinner="saveAccessCode" />
                </form>
            </div>
        </x-card>

        <x-card>
            <x-input
                wire:model.live.debounce.300ms="search"
                :aria-label="__('Search')"
                icon="o-magnifying-glass"
                :placeholder="__('Search doctors...')"
                class="w-full sm:max-w-sm"
            />

            {{-- Mobile card list --}}
            <div class="mt-4 divide-y divide-base-300 md:hidden">
                @forelse ($doctors as $doctor)
                    <div wire:key="mobile-doc-{{ $doctor->id }}" class="space-y-2 py-3 first:pt-0 last:pb-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold">{{ $doctor->name }}</div>
                                <div class="text-xs text-base-content/60">{{ \App\Support\ContactInfo::display($doctor->phone) ?: '—' }}</div>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <x-button :tooltip-left="__('Edit')" :aria-label="__('Edit')" icon="o-pencil" :link="route('doctors.edit', $doctor)" class="btn-ghost btn-sm btn-square" />
                                <x-button :tooltip-left="__('Delete')" :aria-label="__('Delete')"
                                    icon="o-trash"
                                    wire:click="delete({{ $doctor->id }})"
                                    wire:confirm="{{ __('Delete this doctor?') }}"
                                    class="btn-ghost btn-sm btn-square text-error"
                                />
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-sm">
                            <span class="text-xs text-base-content/60">{{ $doctor->deals_count + $doctor->co_deals_count }} {{ __('Deals') }}</span>
                            <x-copy-field :value="$doctor->publicUrl()" :copy-label="__('Copy link')" button-only />
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-sm text-base-content/50">{{ __('No doctors yet.') }}</div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Contact') }}</th>
                            <th>{{ __('Deals') }}</th>
                            <th>{{ __('Public link') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($doctors as $doctor)
                            <tr wire:key="{{ $doctor->id }}">
                                <td class="font-semibold">{{ $doctor->name }}</td>
                                <td>{{ \App\Support\ContactInfo::display($doctor->phone) ?: '—' }}</td>
                                <td>{{ $doctor->deals_count + $doctor->co_deals_count }}</td>
                                <td>
                                    <x-copy-field :value="$doctor->publicUrl()" :copy-label="__('Copy link')" button-only />
                                </td>
                                <td>
                                    <div class="flex gap-1">
                                        <x-button :tooltip-left="__('Edit')" :aria-label="__('Edit')" icon="o-pencil" :link="route('doctors.edit', $doctor)" class="btn-ghost btn-sm btn-square" />
                                        <x-button :tooltip-left="__('Delete')" :aria-label="__('Delete')"
                                            icon="o-trash"
                                            wire:click="delete({{ $doctor->id }})"
                                            wire:confirm="{{ __('Delete this doctor?') }}"
                                            class="btn-ghost btn-sm btn-square text-error"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-base-content/50">{{ __('No doctors yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</section>
