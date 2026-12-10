<?php

namespace Tests\Feature;

use App\Livewire\Catalog\CatalogItemForm;
use App\Livewire\Catalog\CatalogPackageForm;
use App\Livewire\DealForm;
use App\Livewire\DealShow;
use App\Livewire\Doctors\DoctorForm;
use App\Livewire\Sponsors\SponsorShow;
use App\Livewire\Users\UserForm;
use App\Models\Deal;
use App\Models\Item;
use App\Models\PaymentTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Form step 1: errors are never hidden, success messages survive the
 * redirect, and submit buttons wait for running actions and uploads.
 */
class FormBehaviorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());
    }

    // ---- F1: wizard errors are always visible --------------------------------

    public function test_step_two_now_validates_item_quantities(): void
    {
        $this->wizardAtStepTwo()
            ->set('items.0.checked', true)
            ->set('items.0.quantity', -5)
            ->set('finalPrice', '100')
            ->call('nextStep')
            ->assertHasErrors('items.0.quantity')
            ->assertSet('currentStep', 2);
    }

    public function test_saving_jumps_to_the_step_that_holds_the_error(): void
    {
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach(Item::factory()->create()->id, ['is_addon' => true, 'quantity' => 1]);

        // Edit mode allows jumping straight to the summary.
        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->call('goToStep', 4)
            ->set('companyName', '')
            ->call('save')
            ->assertHasErrors('companyName')
            ->assertSet('currentStep', 1);
    }

    public function test_an_error_on_items_while_on_the_summary_shows_step_two(): void
    {
        $item = Item::factory()->create(['quota' => 1]);
        Deal::factory()->create(['status' => 'finalized'])
            ->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->call('goToStep', 4)
            ->call('save')
            ->assertHasErrors('items')
            ->assertSet('currentStep', 2)
            ->assertNoRedirect();
    }

    public function test_payment_term_errors_show_step_three(): void
    {
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach(Item::factory()->create()->id, ['is_addon' => true, 'quantity' => 1]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->call('goToStep', 4)
            ->set('paymentTerms', [['id' => null, 'description' => '', 'due_date' => '', 'amount' => '']])
            ->call('save')
            ->assertHasErrors('paymentTerms.0.description')
            ->assertSet('currentStep', 3);
    }

    // ---- F2: success messages survive the redirect ---------------------------

    public function test_item_form_shows_a_success_toast_after_redirect(): void
    {
        Livewire::test(CatalogItemForm::class)
            ->set('name', 'Booth Baru')
            ->call('save')
            ->assertRedirect(route('catalog.items.index'));

        $this->assertSame('Item created.', session('mary.toast.title'));
    }

    public function test_package_doctor_and_user_forms_show_success_toasts(): void
    {
        Livewire::test(CatalogPackageForm::class)
            ->set('name', 'Tier Baru')
            ->set('defaultPrice', '1000')
            ->call('save')
            ->assertRedirect(route('catalog.packages.index'));
        $this->assertSame('Package created.', session('mary.toast.title'));

        Livewire::test(DoctorForm::class)
            ->set('name', 'Dr. Baru')
            ->call('save')
            ->assertRedirect(route('doctors.index'));
        $this->assertSame('Doctor created.', session('mary.toast.title'));

        Livewire::test(UserForm::class)
            ->set('name', 'Admin Baru')
            ->set('email', 'baru@example.com')
            ->set('password', 'password')
            ->set('passwordConfirmation', 'password')
            ->call('save')
            ->assertRedirect(route('users.index'));
        $this->assertSame('User created.', session('mary.toast.title'));
    }

    public function test_deal_form_shows_a_success_toast_on_the_deal_page(): void
    {
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach(Item::factory()->create()->id, ['is_addon' => true, 'quantity' => 1]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->call('save')
            ->assertRedirect(route('deals.show', $deal));

        $this->assertSame('Deal updated.', session('mary.toast.title'));
    }

    public function test_crud_form_pages_no_longer_render_the_dead_status_alert(): void
    {
        session()->flash('status', 'Should not render here');

        $this->get(route('catalog.items.create'))->assertOk()->assertDontSee('Should not render here');
    }

    // ---- F3/F4: buttons wait for actions and uploads -------------------------

    public function test_wizard_buttons_wait_for_validation_and_uploads(): void
    {
        $form = Livewire::test(DealForm::class);

        $form->assertSeeHtml('wire:target="nextStep"');

        $deal = Deal::factory()->create(['package_id' => null]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->call('goToStep', 4)
            ->assertSeeHtml('wire:target="save, assets"');
    }

    public function test_upload_buttons_wait_for_the_file_upload(): void
    {
        $term = PaymentTerm::factory()->create();
        $deal = $term->deal;

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->assertSeeHtml('wire:target="uploadAssets, assets"')
            ->assertSeeHtml('wire:target="requestProofUpload('.$term->id.'), proofUploads.'.$term->id.'"');

        Livewire::test(SponsorShow::class, ['sponsor' => $deal->sponsor])
            ->assertSeeHtml('wire:target="uploadAssets('.$deal->id.'), dealAssets.'.$deal->id.'"');
    }

    private function wizardAtStepTwo(): Testable
    {
        Item::factory()->create();

        return Livewire::test(DealForm::class)
            ->set('doctorIds', [User::factory()->doctor()->create()->id])
            ->set('companyName', 'PT Form')
            ->set('picName', 'A')
            ->set('picContact', '081234567890')
            ->call('nextStep')
            ->assertSet('currentStep', 2);
    }
}
