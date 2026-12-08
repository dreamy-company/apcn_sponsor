<section class="w-full">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ __('Company Details') }}</h1>
                <p class="mt-1 text-sm text-base-content/60">{{ $sponsor->company_name }}</p>
            </div>
            <x-button :label="__('Back')" icon="o-arrow-left" :link="route('sponsors.show', $sponsor)" class="btn-ghost" />
        </div>

        <form wire:submit="save" class="space-y-6">
            <x-card>
                <h2 class="text-lg font-extrabold">{{ __('Company') }}</h2>
                <div class="mt-4 space-y-4">
                    <x-input :label="__('Legal name')" wire:model="legalName" />
                    <x-textarea :label="__('Address')" wire:model="address" rows="3" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-input :label="__('NPWP')" wire:model="npwp" />
                    </div>
                    <x-textarea :label="__('Billing address')" wire:model="billingAddress" rows="2" />
                    <x-textarea :label="__('Notes')" wire:model="notes" rows="2" />
                </div>
            </x-card>

            <x-card>
                <h2 class="text-lg font-extrabold">{{ __('Email addresses') }}</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($emails as $index => $row)
                        <div wire:key="email-{{ $index }}" class="grid items-start gap-3 sm:grid-cols-[1fr_14rem_auto]">
                            <x-input wire:model="emails.{{ $index }}.email" type="email" :placeholder="__('name@company.com')" :aria-label="__('Email :number', ['number' => $index + 1])" />
                            <x-input wire:model="emails.{{ $index }}.label" :placeholder="__('Label, e.g. Finance')" :aria-label="__('Label for email :number', ['number' => $index + 1])" />
                            <x-button icon="o-trash" type="button" wire:click="removeEmail({{ $index }})" class="btn-ghost btn-circle btn-sm text-error" :aria-label="__('Remove email :number', ['number' => $index + 1])" />
                        </div>
                    @endforeach
                    <x-button :label="__('Add email')" icon="o-plus" type="button" wire:click="addEmail" class="btn-ghost btn-sm" />
                </div>
            </x-card>

            <x-card>
                <h2 class="text-lg font-extrabold">{{ __('Contact persons') }}</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($contacts as $index => $row)
                        <div wire:key="contact-{{ $index }}" class="rounded-box border border-base-300 p-4">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-semibold uppercase text-base-content/50">{{ __('Contact :number', ['number' => $index + 1]) }}</span>
                                <x-button icon="o-trash" type="button" wire:click="removeContact({{ $index }})" class="btn-ghost btn-circle btn-xs text-error" :aria-label="__('Remove contact :number', ['number' => $index + 1])" />
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <x-input :label="__('Name')" wire:model="contacts.{{ $index }}.name" />
                                <x-input :label="__('Position')" wire:model="contacts.{{ $index }}.position" />
                                <x-input :label="__('Phone / WhatsApp')" wire:model="contacts.{{ $index }}.phone" />
                                <x-input :label="__('Email')" type="email" wire:model="contacts.{{ $index }}.email" />
                            </div>
                        </div>
                    @endforeach
                    <x-button :label="__('Add contact person')" icon="o-plus" type="button" wire:click="addContact" class="btn-ghost btn-sm" />
                </div>
            </x-card>

            <x-card>
                <h2 class="mb-4 text-lg font-extrabold">{{ __('Reason (optional)') }}</h2>
                <x-reason-fields :required="false" />
            </x-card>

            <div class="flex justify-end gap-2">
                <x-button :label="__('Cancel')" :link="route('sponsors.show', $sponsor)" class="btn-ghost" />
                <x-button :label="__('Save')" type="submit" class="btn-primary" spinner="save" />
            </div>
        </form>
    </div>
</section>
