<?php

namespace Tests\Feature;

use App\Livewire\DealForm;
use App\Livewire\Doctors\DoctorForm;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Phone fields take digits only; the PIC contact takes a phone or an email.
 * Phones are stored as "+62…" and shown as "+62 812-3456-7890".
 */
class ContactInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());
    }

    public function test_pic_contact_rejects_text_that_is_neither_phone_nor_email(): void
    {
        foreach (['Budi', '0812', 'budi@'] as $contact) {
            $this->initiation($contact)
                ->call('nextStep')
                ->assertHasErrors('picContact')
                ->assertSet('currentStep', 1);
        }
    }

    public function test_pic_contact_accepts_a_phone_or_an_email(): void
    {
        foreach (['0812 3456 7890', 'rina@pharma.test'] as $contact) {
            $this->initiation($contact)
                ->call('nextStep')
                ->assertHasNoErrors()
                ->assertSet('currentStep', 2);
        }
    }

    public function test_the_pic_modal_requires_a_digits_only_phone_number(): void
    {
        Livewire::test(DealForm::class)
            ->call('openPicModal')
            ->assertSee('Digits only, e.g. 081234567890.')
            ->set('newPicName', 'Budi')
            ->set('newPicPhone', 'rina@pharma.test')
            ->call('createPic')
            ->assertHasErrors('newPicPhone');
    }

    public function test_pic_contact_is_stored_normalized(): void
    {
        $this->saveDeal('PT Telepon', '0812-3456-7890');
        $this->saveDeal('PT Surel', 'Rina@Pharma.TEST');

        $this->assertSame('+6281234567890', Sponsor::where('company_name', 'PT Telepon')->sole()->pic_contact);
        $this->assertSame('rina@pharma.test', Sponsor::where('company_name', 'PT Surel')->sole()->pic_contact);
    }

    public function test_doctor_phone_takes_digits_only_and_stays_optional(): void
    {
        Livewire::test(DoctorForm::class)
            ->set('name', 'Dr. Huruf')
            ->set('phone', 'nomor kantor')
            ->call('save')
            ->assertHasErrors('phone');

        Livewire::test(DoctorForm::class)
            ->set('name', 'Dr. Kosong')
            ->set('phone', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(User::where('name', 'Dr. Kosong')->sole()->phone);
    }

    public function test_doctor_phone_fields_use_the_numeric_input(): void
    {
        Livewire::test(DoctorForm::class)
            ->assertSeeHtml('x-data="phoneInput"')
            ->assertSeeHtml('type="tel"')
            ->assertSeeHtml('inputmode="tel"');

        Livewire::test(DealForm::class)
            ->call('openDoctorModal')
            ->assertSeeHtml('x-data="phoneInput"');
    }

    public function test_the_wizard_modal_validates_the_doctor_phone(): void
    {
        Livewire::test(DealForm::class)
            ->call('openDoctorModal')
            ->set('newDoctorName', 'Dr. Modal')
            ->set('newDoctorPhone', '12ab')
            ->call('createDoctor')
            ->assertHasErrors('newDoctorPhone')
            ->assertSet('showDoctorModal', true);
    }

    public function test_contacts_are_displayed_formatted(): void
    {
        $doctor = User::factory()->doctor()->create(['name' => 'Dr. Format', 'phone' => '+6281234567890']);
        $sponsor = Sponsor::factory()->create(['pic_contact' => '+6281299998888']);
        $deal = Deal::factory()->create(['doctor_id' => $doctor->id, 'sponsor_id' => $sponsor->id]);

        $this->get(route('doctors.index'))->assertSee('+62 812-3456-7890');
        $this->get(route('sponsors.index'))->assertSee('+62 812-9999-8888');
        $this->get(route('deals.show', $deal))->assertSee('+62 812-9999-8888');
    }

    private function initiation(string $contact): Testable
    {
        return Livewire::test(DealForm::class)
            ->set('doctorIds', [User::factory()->doctor()->create()->id])
            ->set('companyName', 'PT Kontak')
            ->set('picName', 'Rina')
            ->set('picContact', $contact);
    }

    private function saveDeal(string $company, string $contact): void
    {
        $item = Item::factory()->create();

        $form = Livewire::test(DealForm::class)
            ->set('doctorIds', [User::factory()->doctor()->create()->id])
            ->set('companyName', $company)
            ->set('picName', 'Rina')
            ->set('picContact', $contact)
            ->call('nextStep');

        $index = collect($form->get('items'))->search(fn (array $row): bool => $row['item_id'] === $item->id);

        $form->set("items.{$index}.checked", true)
            ->set('finalPrice', '1000000')
            ->call('nextStep')
            ->set('paymentTerms', [])
            ->call('nextStep')
            ->call('save')
            ->assertHasNoErrors();
    }
}
