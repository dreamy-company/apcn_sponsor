<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ __('Administrators') }}</h1>
                <p class="mt-1 text-base-content/60">{{ __('J4U committee members who can sign in and manage the platform.') }}</p>
            </div>
            <x-button :label="__('New Administrator')" icon="o-plus" :link="route('users.create')" class="btn-primary" />
        </div>

        <x-card>
            <x-input
                wire:model.live.debounce.300ms="search"
                :aria-label="__('Search')"
                icon="o-magnifying-glass"
                :placeholder="__('Search administrators...')"
                class="w-full sm:max-w-sm"
            />

            {{-- Mobile card list --}}
            <div class="mt-4 divide-y divide-base-300 md:hidden">
                @forelse ($users as $user)
                    <div wire:key="mobile-user-{{ $user->id }}" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="avatar avatar-placeholder shrink-0">
                                <span class="w-8 rounded-full bg-primary text-primary-content">
                                    <span class="text-xs font-bold">{{ $user->initials() }}</span>
                                </span>
                            </span>
                            <div class="min-w-0">
                                <div class="truncate font-semibold">{{ $user->name }}</div>
                                <div class="truncate text-xs text-base-content/60">{{ $user->email }}</div>
                            </div>
                        </div>
                        <div class="flex shrink-0 gap-1">
                            <x-button :tooltip-left="__('Edit')" :aria-label="__('Edit')" icon="o-pencil" :link="route('users.edit', $user)" class="btn-ghost btn-sm btn-square" />
                            @if ($user->id !== auth()->id())
                                <x-button :tooltip-left="__('Delete')" :aria-label="__('Delete')"
                                    icon="o-trash"
                                    wire:click="delete({{ $user->id }})"
                                    wire:confirm="{{ __('Delete this administrator?') }}"
                                    class="btn-ghost btn-sm btn-square text-error"
                                />
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-sm text-base-content/50">{{ __('No administrators yet.') }}</div>
                @endforelse
            </div>

            {{-- Desktop table --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Email') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr wire:key="{{ $user->id }}">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="avatar avatar-placeholder">
                                            <span class="w-8 rounded-full bg-primary text-primary-content">
                                                <span class="text-xs font-bold">{{ $user->initials() }}</span>
                                            </span>
                                        </span>
                                        <span class="font-semibold">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    <div class="flex gap-1">
                                        <x-button :tooltip-left="__('Edit')" :aria-label="__('Edit')" icon="o-pencil" :link="route('users.edit', $user)" class="btn-ghost btn-sm btn-square" />
                                        @if ($user->id !== auth()->id())
                                            <x-button :tooltip-left="__('Delete')" :aria-label="__('Delete')"
                                                icon="o-trash"
                                                wire:click="delete({{ $user->id }})"
                                                wire:confirm="{{ __('Delete this administrator?') }}"
                                                class="btn-ghost btn-sm btn-square text-error"
                                            />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-base-content/50">{{ __('No administrators yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</section>
