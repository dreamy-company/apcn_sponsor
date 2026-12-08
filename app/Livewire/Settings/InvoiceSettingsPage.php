<?php

namespace App\Livewire\Settings;

use App\Support\InvoiceSettings;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Mary\Traits\Toast;

#[Title('Invoice settings')]
class InvoiceSettingsPage extends Component
{
    use Toast;

    /** @var array<string, string> */
    public array $form = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->form = InvoiceSettings::all();
    }

    public function save(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->validate([
            'form.issuer_name' => ['required', 'string', 'max:255'],
            'form.issuer_address' => ['required', 'string', 'max:1000'],
            'form.issuer_npwp' => ['nullable', 'string', 'max:50'],
            'form.issuer_email' => ['nullable', 'email', 'max:255'],
            'form.issuer_phone' => ['nullable', 'string', 'max:50'],
            'form.bank_idr' => ['nullable', 'string', 'max:1000'],
            'form.bank_usd' => ['nullable', 'string', 'max:1000'],
            'form.signer_name' => ['nullable', 'string', 'max:255'],
            'form.signer_title' => ['nullable', 'string', 'max:255'],
            'form.footer_note' => ['nullable', 'string', 'max:1000'],
        ], [], collect(InvoiceSettings::FIELDS)->mapWithKeys(fn (string $label, string $field): array => ["form.$field" => __($label)])->all());

        InvoiceSettings::save($this->form);

        $this->success(__('Invoice settings saved.'));
    }

    public function render(): View
    {
        return view('livewire.settings.invoice');
    }
}
