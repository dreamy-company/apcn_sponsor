<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ $doctor ? __('Edit Doctor') : __('New Doctor') }}</h1>
                <p class="mt-1 text-base-content/60">{{ __('A doctor is a non-login initiator with a public read-only link.') }}</p>
            </div>
            <x-button :label="__('Back')" icon="o-arrow-left" :link="route('doctors.index')" class="btn-ghost" />
        </div>

        <x-card>
            <form wire:submit="save" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input :label="__('Name')" wire:model="name" :placeholder="__('Dr. Budi Santoso')" />
                    <x-input :label="__('Contact')" :hint="__('phone / WhatsApp (optional)')" wire:model="phone" placeholder="+62 812 3456 7890" />
                </div>

                @if ($doctor && $doctor->publicUrl())
                    <x-copy-field :label="__('Public link')" :value="$doctor->publicUrl()" />
                @endif

                <div class="flex justify-end gap-3">
                    <x-button :label="__('Cancel')" :link="route('doctors.index')" class="btn-ghost" />
                    <x-button :label="$doctor ? __('Save Changes') : __('Create Doctor')" type="submit" class="btn-primary" spinner="save" />
                </div>
            </form>
        </x-card>
    </div>
</section>
