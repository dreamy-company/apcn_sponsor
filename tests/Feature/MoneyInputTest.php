<?php

namespace Tests\Feature;

use App\Livewire\Catalog\CatalogItemForm;
use App\Livewire\Catalog\CatalogPackageForm;
use App\Livewire\DealForm;
use App\Models\Deal;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * <x-money-input>: the IDR fields render the formatter, keep Mary's label /
 * prefix / error behavior, and still submit plain numbers. The formatting
 * itself is covered by tests/js/money-input.test.js (npm run test:js).
 */
class MoneyInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());
    }

    public function test_component_wires_the_formatter_to_the_bound_property(): void
    {
        $html = $this->renderBlade('<x-money-input wire:model="finalPrice" label="Final Price" />');

        $this->assertStringContainsString("moneyInput('finalPrice', false)", $html);
        $this->assertStringContainsString('Final Price', $html);
        $this->assertStringContainsString('Rp', $html);
        $this->assertStringContainsString('inputmode="decimal"', $html);
        // The visible input must not be bound directly (the formatter owns it).
        $this->assertStringNotContainsString('wire:model="finalPrice"', $html);
    }

    public function test_input_is_named_after_its_label_for_screen_readers(): void
    {
        $html = $this->renderBlade('<x-money-input wire:model="finalPrice" label="Final Price" />');
        $this->assertMatchesRegularExpression('/<input[^>]*aria-label="Final Price"/', $html);

        $html = $this->renderBlade('<x-money-input wire:model="items.0.custom_price" aria-label="Price for Booth" />');
        $this->assertMatchesRegularExpression('/<input[^>]*aria-label="Price for Booth"/', $html);
    }

    public function test_live_modifier_is_passed_to_the_formatter(): void
    {
        $html = $this->renderBlade('<x-money-input wire:model.live="finalPrice" />');

        $this->assertStringContainsString("moneyInput('finalPrice', true)", $html);
    }

    public function test_inputs_in_a_loop_get_distinct_ids(): void
    {
        $html = $this->renderBlade('<x-money-input wire:model="items.0.custom_price" /><x-money-input wire:model="items.1.custom_price" />');

        preg_match_all('/<input[^>]*\bid="([^"]+)"/', $html, $ids);

        $this->assertCount(2, array_unique($ids[1]));
    }

    public function test_every_money_field_uses_the_component(): void
    {
        Livewire::test(CatalogItemForm::class)->assertSeeHtml("moneyInput('defaultPrice', false)");
        Livewire::test(CatalogPackageForm::class)->assertSeeHtml("moneyInput('defaultPrice', false)");

        $item = Item::factory()->create(['default_price' => 1000]);
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        $form = Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason');

        $form->call('goToStep', 2)
            // Live (debounced) so typing a price flips it to manual right away.
            ->assertSeeHtml("moneyInput('finalPrice', true)")
            ->assertSeeHtml("moneyInput('items.0.custom_price', false)");

        $form->call('goToStep', 3)
            ->call('addPaymentTerm')
            // Live (debounced in money-input.js) so the term summary follows typing.
            ->assertSeeHtml("moneyInput('paymentTerms.0.amount', true)");
    }

    public function test_validation_errors_still_show_on_the_money_field(): void
    {
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach(Item::factory()->create()->id, ['is_addon' => true, 'quantity' => 1]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->call('goToStep', 2)
            ->set('finalPrice', 'abc')
            ->call('nextStep')
            ->assertHasErrors('finalPrice')
            ->assertSee(__('validation.numeric', ['attribute' => 'final price']));
    }

    public function test_plain_numbers_from_the_formatter_are_saved_unchanged(): void
    {
        Livewire::test(CatalogItemForm::class)
            ->set('name', 'Booth Rupiah')
            ->set('defaultPrice', '1086000000') // what the formatter sends for "1.086.000.000"
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals('1086000000.00', Item::where('name', 'Booth Rupiah')->value('default_price'));
    }

    /**
     * Render a Blade snippet outside a request (no session-shared $errors).
     */
    private function renderBlade(string $template): string
    {
        // In a request, ShareErrorsFromSession shares $errors with every view
        // (including nested components); do the same here.
        view()->share('errors', new ViewErrorBag);

        return Blade::render($template);
    }
}
