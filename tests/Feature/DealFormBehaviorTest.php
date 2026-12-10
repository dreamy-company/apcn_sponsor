<?php

namespace Tests\Feature;

use App\Livewire\DealForm;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Characterization tests for DealForm wizard behavior that had no direct
 * coverage: add-on price arithmetic, package switching, shared inclusions
 * and quota checks at step 2, and the inline "new doctor" modal.
 */
class DealFormBehaviorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());
    }

    // ---- Add-on price follows quantity ---------------------------------------

    public function test_checking_an_add_on_prefills_unit_price_times_quantity(): void
    {
        $item = Item::factory()->create(['default_price' => 1_500_000]);

        $form = Livewire::test(DealForm::class);
        $index = $this->rowIndex($form, $item);

        $form->set("items.$index.custom_price", '')
            ->set("items.$index.quantity", 3)
            ->set("items.$index.checked", true)
            ->assertSet("items.$index.custom_price", '4500000');
    }

    public function test_changing_a_checked_add_on_quantity_recomputes_its_price(): void
    {
        $item = Item::factory()->create(['default_price' => 250_000]);

        $form = Livewire::test(DealForm::class);
        $index = $this->rowIndex($form, $item);

        $form->set("items.$index.checked", true)
            ->set("items.$index.quantity", 4)
            ->assertSet("items.$index.custom_price", '1000000')
            ->set("items.$index.quantity", '')
            ->assertSet("items.$index.custom_price", '250000'); // blank = 1 unit
    }

    public function test_quantity_of_an_unchecked_add_on_does_not_touch_its_price(): void
    {
        $item = Item::factory()->create(['default_price' => 100]);

        $form = Livewire::test(DealForm::class);
        $index = $this->rowIndex($form, $item);
        $before = $form->get("items.$index.custom_price");

        $form->set("items.$index.quantity", 9)
            ->assertSet("items.$index.custom_price", $before);
    }

    public function test_a_manually_entered_add_on_price_is_kept_when_checking(): void
    {
        $item = Item::factory()->create(['default_price' => 100]);

        $form = Livewire::test(DealForm::class);
        $index = $this->rowIndex($form, $item);

        $form->set("items.$index.custom_price", '777')
            ->set("items.$index.checked", true)
            ->assertSet("items.$index.custom_price", '777');
    }

    public function test_add_on_without_a_rate_card_price_is_not_auto_priced(): void
    {
        $item = Item::factory()->create(['default_price' => null]);

        $form = Livewire::test(DealForm::class);
        $index = $this->rowIndex($form, $item);

        $form->set("items.$index.checked", true)
            ->set("items.$index.quantity", 5)
            ->assertSet("items.$index.custom_price", '');
    }

    // ---- Package switching ---------------------------------------------------

    public function test_switching_package_keeps_add_on_choices_and_prechecks_base_items(): void
    {
        $base = Item::factory()->create(['name' => 'A Base Booth']);
        $addon = Item::factory()->create(['name' => 'B Add-on Banner', 'default_price' => 100]);
        $package = Package::create(['name' => 'Tier X', 'default_price' => 5000, 'quota' => null]);
        $package->items()->attach($base->id, ['quantity' => 2]);

        $form = Livewire::test(DealForm::class);
        $addonIndex = $this->rowIndex($form, $addon);

        $form->set("items.$addonIndex.checked", true)
            ->set("items.$addonIndex.custom_price", '999')
            ->set('packageId', $package->id);

        $baseIndex = $this->rowIndex($form, $base);

        $form->assertSet("items.$baseIndex.checked", true)
            ->assertSet("items.$baseIndex.is_addon", false)
            ->assertSet("items.$baseIndex.quantity", 2)
            ->assertSet("items.$addonIndex.checked", true)
            ->assertSet("items.$addonIndex.custom_price", '999')
            // Not typed by hand yet: package price + the checked add-on (BR-02).
            ->assertSet('finalPrice', '5999');
    }

    // ---- Step 2 gate: selection and quota ------------------------------------

    public function test_step_two_requires_at_least_one_item(): void
    {
        Item::factory()->create();

        $this->wizardAtStepTwo()
            ->set('finalPrice', '100')
            ->call('nextStep')
            ->assertHasErrors('items')
            ->assertSet('currentStep', 2);
    }

    public function test_step_two_blocks_an_item_whose_quota_is_used_up(): void
    {
        $item = Item::factory()->create(['quota' => 1]);
        Deal::factory()->create(['status' => 'finalized'])
            ->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        $form = $this->wizardAtStepTwo();
        $index = $this->rowIndex($form, $item);

        $form->set("items.$index.checked", true)
            ->set('finalPrice', '100')
            ->call('nextStep')
            ->assertHasErrors('items')
            ->assertSet('currentStep', 2);
    }

    public function test_a_shared_inclusion_never_counts_against_quota(): void
    {
        $item = Item::factory()->create(['quota' => 1]);
        Deal::factory()->create(['status' => 'finalized'])
            ->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        $form = $this->wizardAtStepTwo();
        $index = $this->rowIndex($form, $item);

        $form->set("items.$index.checked", true)
            ->set("items.$index.quantity", null) // shared
            ->set('finalPrice', '100')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 3);
    }

    public function test_a_full_package_is_blocked_at_step_two(): void
    {
        Item::factory()->create();
        $package = Package::create(['name' => 'Full Tier', 'default_price' => 10, 'quota' => 1]);
        Deal::factory()->create(['status' => 'finalized', 'package_id' => $package->id]);

        $this->wizardAtStepTwo()
            ->set('packageId', $package->id)
            ->set('items.0.checked', true)
            ->call('nextStep')
            ->assertHasErrors('items')
            ->assertSet('currentStep', 2);
    }

    // ---- Inline doctor modal -------------------------------------------------

    public function test_new_doctor_without_phone_is_stored_with_null_phone(): void
    {
        $form = Livewire::test(DealForm::class)
            ->call('openDoctorModal')
            ->set('newDoctorName', 'Dr. Tanpa Telepon')
            ->set('newDoctorPhone', '')
            ->call('createDoctor')
            ->assertSet('showDoctorModal', false);

        $doctor = User::where('name', 'Dr. Tanpa Telepon')->firstOrFail();

        $this->assertNull($doctor->phone);
        $form->assertSet('doctorIds', [$doctor->id]);
    }

    // ---- Edit mode -----------------------------------------------------------

    public function test_edit_mode_loads_existing_lines_and_unlocks_all_steps(): void
    {
        $item = Item::factory()->create();
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach($item->id, ['is_addon' => true, 'quantity' => 3, 'custom_price' => 1234]);

        $form = Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason');
        $index = $this->rowIndex($form, $item);

        $form->assertSet('maxVisited', 4)
            ->assertSet("items.$index.checked", true)
            ->assertSet("items.$index.quantity", 3)
            ->assertSet("items.$index.custom_price", '1234.00');
    }

    private function wizardAtStepTwo(): Testable
    {
        return Livewire::test(DealForm::class)
            ->set('doctorIds', [User::factory()->doctor()->create()->id])
            ->set('companyName', 'PT Karakter')
            ->set('picName', 'A')
            ->set('picContact', '081234567890')
            ->call('nextStep')
            ->assertSet('currentStep', 2);
    }

    private function rowIndex(Testable $form, Item $item): int
    {
        $index = collect($form->get('items'))->search(fn (array $row): bool => $row['item_id'] === $item->id);

        $this->assertIsInt($index, "Item {$item->name} is not in the wizard.");

        return $index;
    }
}
