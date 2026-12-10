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
 * BR-02: the final price follows package + add-on prices until J4U types a
 * price of their own; "Use calculated total" makes it follow again.
 */
class FinalPriceAutoTest extends TestCase
{
    use RefreshDatabase;

    private Package $package;

    private Item $gala;

    private Item $banner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());

        $base = Item::factory()->create(['name' => 'A Booth']);
        $this->gala = Item::factory()->create(['name' => 'B Gala Dinner', 'default_price' => 1_000_000]);
        $this->banner = Item::factory()->create(['name' => 'C Banner', 'default_price' => 250_000]);

        $this->package = Package::create(['name' => 'Gold', 'default_price' => 5_000_000, 'quota' => null]);
        $this->package->items()->attach($base->id, ['quantity' => 1]);
    }

    public function test_the_final_price_follows_package_and_add_ons(): void
    {
        $form = $this->stepTwo()
            ->set('packageId', $this->package->id)
            ->assertSet('finalPrice', '5000000')
            ->assertSet('finalPriceManual', false);

        $form->set($this->field($form, $this->gala, 'checked'), true)
            ->assertSet('finalPrice', '6000000')
            ->set($this->field($form, $this->gala, 'quantity'), 2)       // rate card × 2
            ->assertSet('finalPrice', '7000000')
            ->set($this->field($form, $this->gala, 'custom_price'), '1500000')  // negotiated add-on price
            ->assertSet('finalPrice', '6500000')
            ->set($this->field($form, $this->banner, 'checked'), true)
            ->assertSet('finalPrice', '6750000')
            ->set($this->field($form, $this->gala, 'checked'), false)
            ->assertSet('finalPrice', '5250000')
            ->assertSee('Calculated total')
            ->assertSee('Rp 5.250.000');
    }

    public function test_a_typed_price_is_kept_when_items_change(): void
    {
        $form = $this->stepTwo()->set('packageId', $this->package->id);

        $form->set('finalPrice', '4500000')               // discount
            ->assertSet('finalPriceManual', true)
            ->set($this->field($form, $this->gala, 'checked'), true)
            ->assertSet('finalPrice', '4500000')
            ->assertSee('Final price is Rp 1.500.000 below the calculated total.')
            ->assertSeeHtml('data-test="use-calculated-price"');
    }

    public function test_typing_exactly_the_calculated_total_keeps_it_automatic(): void
    {
        $form = $this->stepTwo()->set('packageId', $this->package->id)
            ->set('finalPrice', '5000000')
            ->assertSet('finalPriceManual', false);

        $form->set($this->field($form, $this->banner, 'checked'), true)
            ->assertSet('finalPrice', '5250000');
    }

    public function test_use_calculated_total_follows_the_items_again(): void
    {
        $form = $this->stepTwo()->set('packageId', $this->package->id)
            ->set('finalPrice', '1')
            ->call('useCalculatedPrice')
            ->assertSet('finalPriceManual', false)
            ->assertSet('finalPrice', '5000000');

        $form->set($this->field($form, $this->banner, 'checked'), true)
            ->assertSet('finalPrice', '5250000');
    }

    public function test_percent_payment_terms_follow_the_automatic_price(): void
    {
        $form = $this->stepTwo()->set('packageId', $this->package->id)
            ->set('paymentTerms.0.mode', 'percent')
            ->set('paymentTerms.0.percent', '50')
            ->assertSet('paymentTerms.0.amount', '2500000');

        $form->set($this->field($form, $this->gala, 'checked'), true)
            ->assertSet('paymentTerms.0.amount', '3000000');
    }

    public function test_editing_never_changes_a_saved_negotiated_price(): void
    {
        $deal = Deal::factory()->create(['package_id' => $this->package->id, 'final_price' => 4_000_000]);
        $deal->items()->attach($this->gala->id, ['is_addon' => true, 'custom_price' => 1_000_000, 'quantity' => 1]);

        $form = Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->assertSet('finalPriceManual', true)
            ->assertSet('finalPrice', '4000000.00');

        $form->set($this->field($form, $this->banner, 'checked'), true)
            ->assertSet('finalPrice', '4000000.00');
    }

    public function test_editing_a_deal_priced_at_its_total_keeps_following_it(): void
    {
        $deal = Deal::factory()->create(['package_id' => $this->package->id, 'final_price' => 6_000_000]);
        $deal->items()->attach($this->gala->id, ['is_addon' => true, 'custom_price' => 1_000_000, 'quantity' => 1]);

        $form = Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->assertSet('finalPriceManual', false);

        $form->set($this->field($form, $this->banner, 'checked'), true)
            ->assertSet('finalPrice', '6250000');
    }

    public function test_the_saved_price_is_the_one_shown(): void
    {
        $form = $this->stepTwo()->set('packageId', $this->package->id);

        $form->set($this->field($form, $this->gala, 'checked'), true)
            ->call('nextStep')
            ->set('paymentTerms', [])
            ->call('nextStep')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('6000000.00', Deal::latest('id')->firstOrFail()->final_price);
    }

    private function stepTwo(): Testable
    {
        return Livewire::test(DealForm::class)
            ->set('doctorIds', [User::factory()->doctor()->create()->id])
            ->set('companyName', 'PT Harga Otomatis')
            ->set('picName', 'Rina')
            ->set('picContact', '081234567890')
            ->call('nextStep')
            ->assertSet('currentStep', 2);
    }

    private function field(Testable $form, Item $item, string $field): string
    {
        $index = collect($form->get('items'))->search(fn (array $row): bool => $row['item_id'] === $item->id);

        return "items.{$index}.{$field}";
    }
}
