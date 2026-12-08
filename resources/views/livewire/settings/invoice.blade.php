<section class="w-full">
    @include('partials.settings-heading')

    <h2 class="sr-only">{{ __('Invoice settings') }}</h2>

    <x-settings.layout :heading="__('Invoice')" :subheading="__('Issuer details printed on every invoice. Invoices carry no VAT (PPN) and no tax invoice (faktur pajak) is issued.')">
        <form wire:submit="save" class="space-y-4">
            <x-input :label="__('Issuer name')" wire:model="form.issuer_name" required />
            <x-textarea :label="__('Address')" wire:model="form.issuer_address" rows="3" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input :label="__('Email')" wire:model="form.issuer_email" type="email" />
                <x-input :label="__('Phone')" wire:model="form.issuer_phone" />
            </div>
            <x-input :label="__('NPWP (optional)')" wire:model="form.issuer_npwp" />

            <x-textarea
                :label="__('Bank account for IDR payments')"
                wire:model="form.bank_idr"
                rows="3"
                :hint="__('Bank name, account number, account holder — one per line.')"
            />
            <x-textarea
                :label="__('Bank account for USD payments')"
                wire:model="form.bank_usd"
                rows="4"
                :hint="__('Bank name, account number, account holder, SWIFT code — one per line.')"
            />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input :label="__('Signer name')" wire:model="form.signer_name" />
                <x-input :label="__('Signer title')" wire:model="form.signer_title" />
            </div>
            <x-textarea :label="__('Footer note (optional)')" wire:model="form.footer_note" rows="2" />

            <div class="flex justify-end">
                <x-button :label="__('Save')" type="submit" class="btn-primary" spinner="save" />
            </div>
        </form>
    </x-settings.layout>
</section>
