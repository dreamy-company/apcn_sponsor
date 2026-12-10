<?php

namespace Tests\Feature;

use App\Livewire\DealForm;
use App\Models\Deal;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Payment terms entered as an amount or as a percentage of the final price,
 * with the running summary and the "fill remaining" / "split evenly" helpers.
 * Only the amount is stored.
 */
class PaymentTermInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());
    }

    public function test_a_percent_term_derives_its_amount_from_the_final_price(): void
    {
        $this->form('1750000000')
            ->set('paymentTerms.0.mode', 'percent')
            ->set('paymentTerms.0.percent', '30')
            ->assertSet('paymentTerms.0.amount', '525000000')
            ->set('paymentTerms.0.percent', '33,33')   // Indonesian decimal comma
            ->assertSet('paymentTerms.0.percent', '33.33')
            ->assertSet('paymentTerms.0.amount', '583275000');
    }

    public function test_switching_mode_keeps_the_amount(): void
    {
        $this->form('1000000000')
            ->set('paymentTerms.0.amount', '250000000')
            ->assertSet('paymentTerms.0.percent', '25')
            ->set('paymentTerms.0.mode', 'percent')
            ->assertSet('paymentTerms.0.amount', '250000000')
            ->assertSet('paymentTerms.0.percent', '25')
            ->set('paymentTerms.0.mode', 'amount')
            ->assertSet('paymentTerms.0.amount', '250000000');
    }

    public function test_changing_the_final_price_moves_percent_terms_but_not_amount_terms(): void
    {
        $this->form('1000000000')
            ->call('addPaymentTerm')
            ->set('paymentTerms.0.mode', 'percent')
            ->set('paymentTerms.0.percent', '50')
            ->set('paymentTerms.1.amount', '100000000')
            ->set('finalPrice', '2000000000')
            ->assertSet('paymentTerms.0.amount', '1000000000')
            ->assertSet('paymentTerms.1.amount', '100000000')
            ->assertSet('paymentTerms.1.percent', '5');
    }

    public function test_fill_remaining_tops_a_term_up_to_the_final_price(): void
    {
        $this->form('1000000000')
            ->call('addPaymentTerm')
            ->set('paymentTerms.0.amount', '300000000')
            ->call('fillRemaining', 1)
            ->assertSet('paymentTerms.1.amount', '700000000')
            ->assertSet('paymentTerms.1.percent', '70')
            // Recomputing the same term ignores its own current value.
            ->call('fillRemaining', 1)
            ->assertSet('paymentTerms.1.amount', '700000000')
            // Already over the final price: never negative.
            ->set('paymentTerms.0.amount', '1200000000')
            ->call('fillRemaining', 1)
            ->assertSet('paymentTerms.1.amount', '0');
    }

    public function test_split_evenly_adds_up_to_the_final_price_exactly(): void
    {
        $form = $this->form('1000000000')
            ->call('addPaymentTerm')
            ->call('addPaymentTerm')
            ->set('paymentTerms.1.mode', 'percent')
            ->call('splitEvenly');

        $terms = $form->get('paymentTerms');

        $this->assertSame(['333333333', '333333333', '333333334'], array_column($terms, 'amount'));
        $this->assertSame(['amount', 'amount', 'amount'], array_column($terms, 'mode'));
    }

    public function test_the_summary_shows_what_is_left_or_over(): void
    {
        $this->form('1000000000')
            ->set('paymentTerms.0.amount', '400000000')
            ->assertSeeHtml('data-test="term-summary"')
            ->assertSee('Rp 600.000.000 of the final price is not in a term yet.')
            ->set('paymentTerms.0.amount', '1000000000')
            ->assertSee('The terms add up to the final price.')
            ->set('paymentTerms.0.amount', '1100000000')
            ->assertSee('The terms exceed the final price by Rp 100.000.000.');
    }

    public function test_a_typed_percentage_must_be_between_0_and_100(): void
    {
        $this->form('1000000000')
            ->set('paymentTerms.0.mode', 'percent')
            ->set('paymentTerms.0.percent', '120')
            ->call('nextStep')
            ->assertHasErrors('paymentTerms.0.percent')
            ->assertSet('currentStep', 3);
    }

    public function test_an_amount_term_may_exceed_the_final_price(): void
    {
        // BR-03: terms need not add up to the final price.
        $this->form('1000000000')
            ->set('paymentTerms.0.amount', '1500000000')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 4);
    }

    public function test_only_the_amount_is_stored_and_editing_shows_its_share(): void
    {
        $this->form('1750000000')
            ->set('paymentTerms.0.mode', 'percent')
            ->set('paymentTerms.0.percent', '40')
            ->call('nextStep')
            ->call('save');

        $deal = Deal::latest('id')->firstOrFail();
        $this->assertSame('700000000.00', $deal->paymentTerms()->sole()->amount);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->assertSet('paymentTerms.0.mode', 'amount')
            ->assertSet('paymentTerms.0.percent', '40');
    }

    public function test_terms_set_without_mode_are_completed_as_amount_terms(): void
    {
        $this->form('1000000000')
            ->set('paymentTerms', [['description' => 'Termin 1', 'due_date' => '2027-01-15', 'amount' => '250000000']])
            ->assertSet('paymentTerms.0.mode', 'amount')
            ->assertSet('paymentTerms.0.percent', '25');
    }

    /**
     * New deal on step 3 with a custom item, the given final price and one
     * described, dated term.
     */
    private function form(string $finalPrice): Testable
    {
        $doctor = User::factory()->doctor()->create();
        $item = Item::factory()->create();

        $form = Livewire::test(DealForm::class)
            ->set('doctorIds', [$doctor->id])
            ->set('companyName', 'PT Termin Sejahtera')
            ->set('picName', 'Budi')
            ->set('picContact', '+62 812 0000 0000')
            ->call('nextStep');

        $index = collect($form->get('items'))->search(fn (array $row): bool => $row['item_id'] === $item->id);

        return $form
            ->set("items.{$index}.checked", true)
            ->set('finalPrice', $finalPrice)
            ->call('nextStep')
            ->assertSet('currentStep', 3)
            ->set('paymentTerms.0.description', 'Termin 1')
            ->set('paymentTerms.0.due_date', '2027-01-15');
    }
}
