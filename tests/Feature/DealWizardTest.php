<?php

namespace Tests\Feature;

use App\Enums\DealStatus;
use App\Enums\UserRole;
use App\Livewire\DealForm;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
use App\Models\Pic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DealWizardTest extends TestCase
{
    use RefreshDatabase;

    public function test_next_is_blocked_until_the_step_validates(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        Livewire::test(DealForm::class)
            ->call('nextStep')
            ->assertHasErrors(['doctorIds', 'companyName', 'picName', 'picContact'])
            ->assertSet('currentStep', 1);
    }

    public function test_step_two_requires_at_least_one_item(): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $doctor = User::factory()->doctor()->create();
        Item::factory()->create(); // exists but not part of any package → add-on, unchecked

        Livewire::test(DealForm::class)
            ->set('doctorIds', [$doctor->id])
            ->set('companyName', 'PT Contoh')
            ->set('picName', 'Budi')
            ->set('picContact', '081234567890')
            ->call('nextStep')          // → step 2
            ->set('finalPrice', '1000')
            ->call('nextStep')          // no items checked
            ->assertHasErrors('items')
            ->assertSet('currentStep', 2);
    }

    public function test_cannot_jump_to_an_unvisited_step(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        Livewire::test(DealForm::class)
            ->call('goToStep', 4)
            ->assertSet('currentStep', 1);
    }

    public function test_full_wizard_creates_a_deal(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        $doctor = User::factory()->doctor()->create();
        $item = Item::factory()->create();
        $package = Package::factory()->create(['default_price' => 250_000_000]);
        $package->items()->attach($item->id);

        Livewire::test(DealForm::class)
            ->set('doctorIds', [$doctor->id])
            ->set('companyName', 'PT Contoh Sejahtera')
            ->set('picName', 'Budi Santoso')
            ->set('picContact', '+62 812 0000 0000')
            ->call('nextStep')                       // → step 2
            ->assertSet('currentStep', 2)
            ->set('packageId', $package->id)         // base item auto-checked, price prefilled
            ->call('nextStep')                       // → step 3
            ->assertSet('currentStep', 3)
            ->set('paymentTerms', [
                ['description' => 'Termin 1', 'due_date' => '2027-01-15', 'amount' => '250000000'],
            ])
            ->call('nextStep')                       // → step 4 (Summary)
            ->assertSet('currentStep', 4)
            ->call('save');

        $this->assertDatabaseHas('deals', [
            'doctor_id' => $doctor->id,
            'package_id' => $package->id,
            'status' => DealStatus::Draft->value,
        ]);
    }

    public function test_tier_quantities_are_copied_onto_the_deal(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        $doctor = User::factory()->doctor()->create();
        $booth = Item::factory()->create(['type' => 'booth']);
        $package = Package::factory()->create(['default_price' => 250_000_000]);
        $package->items()->attach($booth->id, ['quantity' => 8]);

        Livewire::test(DealForm::class)
            ->set('doctorIds', [$doctor->id])
            ->set('companyName', 'PT Booth Delapan')
            ->set('picName', 'Budi Santoso')
            ->set('picContact', '+62 812 0000 0000')
            ->call('nextStep')
            ->set('packageId', $package->id)
            ->call('nextStep')
            ->set('paymentTerms', [
                ['description' => 'Termin 1', 'due_date' => '2027-01-15', 'amount' => '250000000'],
            ])
            ->call('nextStep')
            ->call('save');

        $deal = Deal::whereHas('sponsor', fn ($q) => $q->where('company_name', 'PT Booth Delapan'))->firstOrFail();

        $this->assertSame(8, $deal->items()->where('items.id', $booth->id)->first()->pivot->quantity);
    }

    public function test_j4u_can_create_a_doctor_from_the_wizard(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        $component = Livewire::test(DealForm::class)
            ->call('openDoctorModal')
            ->assertSet('showDoctorModal', true)
            ->set('newDoctorName', 'Dr. Baru')
            ->set('newDoctorPhone', '+62 812 3456 7890')
            ->call('createDoctor')
            ->assertSet('showDoctorModal', false)
            ->assertSee('Dr. Baru');

        $doctor = User::where('name', 'Dr. Baru')->firstOrFail();

        $this->assertSame(UserRole::Doctor, $doctor->role);
        $this->assertSame('+6281234567890', $doctor->phone, 'Stored normalized.');
        $this->assertNotNull($doctor->public_token);
        $component->assertSet('doctorIds', [$doctor->id]);
    }

    public function test_new_doctor_requires_a_name(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        Livewire::test(DealForm::class)
            ->call('openDoctorModal')
            ->set('newDoctorName', '')
            ->call('createDoctor')
            ->assertHasErrors(['newDoctorName' => 'required'])
            ->assertSet('showDoctorModal', true);

        $this->assertSame(0, User::doctors()->count());
    }

    public function test_j4u_can_create_a_pic_from_the_wizard(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        $component = Livewire::test(DealForm::class)
            ->call('openPicModal')
            ->assertSet('showPicModal', true)
            ->set('newPicName', 'Budi PIC')
            ->set('newPicPhone', '+62 812 3456 7890')
            ->call('createPic')
            ->assertSet('showPicModal', false)
            ->assertSee('Budi PIC');

        $pic = Pic::where('name', 'Budi PIC')->firstOrFail();

        $this->assertSame('+6281234567890', $pic->phone, 'Stored normalized.');
        $component->assertSet('picId', $pic->id)
            ->assertSet('picName', 'Budi PIC')
            ->assertSet('picContact', '+6281234567890');
    }

    public function test_new_pic_requires_a_name_and_phone(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        Livewire::test(DealForm::class)
            ->call('openPicModal')
            ->set('newPicName', '')
            ->set('newPicPhone', '')
            ->call('createPic')
            ->assertHasErrors(['newPicName' => 'required', 'newPicPhone' => 'required'])
            ->assertSet('showPicModal', true);

        $this->assertSame(0, Pic::count());
    }

    public function test_selecting_a_pic_populates_sponsor_pic_on_save(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        $doctor = User::factory()->doctor()->create();
        $pic = Pic::factory()->create(['name' => 'Ani PIC', 'phone' => '+6281122334455']);
        $item = Item::factory()->create();
        $package = Package::factory()->create(['default_price' => 100_000_000]);
        $package->items()->attach($item->id);

        Livewire::test(DealForm::class)
            ->set('doctorIds', [$doctor->id])
            ->set('companyName', 'PT Sponsor PIC')
            ->set('picId', $pic->id)
            ->call('nextStep')
            ->assertSet('currentStep', 2)
            ->set('packageId', $package->id)
            ->call('nextStep')
            ->set('paymentTerms', [
                ['description' => 'Termin 1', 'due_date' => '2027-01-15', 'amount' => '100000000'],
            ])
            ->call('nextStep')
            ->call('save');

        $this->assertDatabaseHas('sponsors', [
            'company_name' => 'PT Sponsor PIC',
            'pic_name' => 'Ani PIC',
            'pic_contact' => '+6281122334455',
        ]);
    }
}
