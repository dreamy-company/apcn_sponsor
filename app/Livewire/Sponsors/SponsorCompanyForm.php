<?php

namespace App\Livewire\Sponsors;

use App\Actions\Sponsor\UpdateCompanyDetailsAction;
use App\DTOs\Activity\ActivityContext;
use App\DTOs\Sponsor\CompanyDetailsData;
use App\Livewire\Concerns\WithActivityReason;
use App\Models\Sponsor;
use App\Models\SponsorContact;
use App\Models\SponsorEmail;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Mary\Traits\Toast;

/**
 * J4U edits a company's details for tracing: legal data, several emails and
 * contact persons. Admin-only — the company never edits this.
 */
class SponsorCompanyForm extends Component
{
    use Toast, WithActivityReason;

    #[Locked]
    public Sponsor $sponsor;

    public string $legalName = '';

    public string $address = '';

    public string $npwp = '';

    public string $billingAddress = '';

    public string $notes = '';

    /** @var array<int, array{email: string, label: string}> */
    public array $emails = [];

    /** @var array<int, array{name: string, position: string, phone: string, email: string}> */
    public array $contacts = [];

    public function mount(Sponsor $sponsor): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->sponsor = $sponsor->load(['emails', 'contacts']);
        $this->legalName = (string) ($sponsor->legal_name ?? $sponsor->company_name);
        $this->address = (string) $sponsor->address;
        $this->npwp = (string) $sponsor->npwp;
        $this->billingAddress = (string) $sponsor->billing_address;
        $this->notes = (string) $sponsor->company_notes;

        $this->emails = $sponsor->emails->map(fn (SponsorEmail $e): array => ['email' => $e->email, 'label' => (string) $e->label])->values()->all();
        $this->contacts = $sponsor->contacts->map(fn (SponsorContact $c): array => [
            'name' => $c->name,
            'position' => (string) $c->position,
            'phone' => (string) $c->phone,
            'email' => (string) $c->email,
        ])->values()->all();

        if ($this->emails === []) {
            $this->addEmail();
        }

        if ($this->contacts === []) {
            $this->contacts[] = ['name' => $sponsor->pic_name, 'position' => '', 'phone' => $sponsor->pic_contact, 'email' => ''];
        }
    }

    /**
     * The reason is optional here and typed on the page.
     *
     * @return array<string, string>
     */
    protected function reasonActions(): array
    {
        return [];
    }

    public function addEmail(): void
    {
        $this->emails[] = ['email' => '', 'label' => ''];
    }

    public function removeEmail(int $index): void
    {
        unset($this->emails[$index]);
        $this->emails = array_values($this->emails);
    }

    public function addContact(): void
    {
        $this->contacts[] = ['name' => '', 'position' => '', 'phone' => '', 'email' => ''];
    }

    public function removeContact(int $index): void
    {
        unset($this->contacts[$index]);
        $this->contacts = array_values($this->contacts);
    }

    public function save(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->validate([
            'legalName' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'npwp' => ['nullable', 'string', 'max:50'],
            'billingAddress' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'emails' => ['array', 'max:20'],
            'emails.*.email' => ['nullable', 'email', 'max:255'],
            'emails.*.label' => ['nullable', 'string', 'max:100'],
            'contacts' => ['array', 'max:20'],
            'contacts.*.name' => ['nullable', 'string', 'max:255'],
            'contacts.*.position' => ['nullable', 'string', 'max:255'],
            'contacts.*.phone' => ['nullable', 'string', 'max:50'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'emails.*.email' => __('email'),
            'contacts.*.email' => __('contact email'),
        ]);

        app(UpdateCompanyDetailsAction::class)->execute(
            $this->sponsor,
            CompanyDetailsData::fromInput(
                $this->legalName,
                $this->address,
                $this->npwp,
                $this->billingAddress,
                $this->notes,
                $this->emails,
                $this->contacts,
            ),
            ActivityContext::optional($this->reason, $this->reasonSource, $this->reasonChannel),
        );

        $this->success(__('Company details saved.'), redirectTo: route('sponsors.show', $this->sponsor));
    }

    public function render(): View
    {
        return view('livewire.sponsors.sponsor-company-form');
    }
}
