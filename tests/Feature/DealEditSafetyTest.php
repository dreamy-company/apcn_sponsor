<?php

namespace Tests\Feature;

use App\Actions\Deal\UpdateDealAction;
use App\DTOs\Deal\DealData;
use App\Enums\DealStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\DealNotEditableException;
use App\Livewire\DealForm;
use App\Models\Deal;
use App\Models\Item;
use App\Models\PaymentTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * BR-05 (finalized deals are immutable) and payment-term sync on edit
 * (editing a draft must not wipe paid status or transfer proofs).
 */
class DealEditSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());
    }

    // ---- BR-05: finalized deals are read-only --------------------------------

    public function test_edit_page_of_a_finalized_deal_is_forbidden(): void
    {
        $deal = Deal::factory()->create(['status' => DealStatus::Finalized]);

        $this->get(route('deals.edit', $deal))->assertForbidden();
    }

    public function test_update_action_refuses_a_finalized_deal(): void
    {
        $deal = Deal::factory()->create(['status' => DealStatus::Finalized, 'final_price' => 500]);

        $this->expectException(DealNotEditableException::class);

        try {
            app(UpdateDealAction::class)->execute($deal, $this->data($deal, finalPrice: '1'), $this->reason());
        } finally {
            $this->assertEquals('500.00', $deal->fresh()->final_price);
        }
    }

    public function test_saving_a_form_whose_deal_was_finalized_meanwhile_changes_nothing(): void
    {
        $deal = $this->draftWithItem(['final_price' => 500]);

        $form = Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason');

        // Finalized in another tab after the form was opened.
        Deal::whereKey($deal->id)->update(['status' => DealStatus::Finalized->value]);

        $form->set('finalPrice', '1')
            ->call('save')
            ->assertHasErrors('items')
            ->assertNoRedirect();

        $this->assertEquals('500.00', $deal->fresh()->final_price);
    }

    public function test_a_draft_deal_is_still_editable(): void
    {
        $deal = $this->draftWithItem(['final_price' => 500]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->set('finalPrice', '750')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('deals.show', $deal));

        $this->assertEquals('750.00', $deal->fresh()->final_price);
    }

    // ---- Payment terms are synced by id --------------------------------------

    public function test_editing_a_draft_keeps_paid_status_and_proof_of_existing_terms(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('payment-proofs/1/proof.pdf', 'pdf');

        $deal = $this->draftWithItem();
        $term = PaymentTerm::factory()->create([
            'deal_id' => $deal->id,
            'description' => 'DP 50%',
            'status' => PaymentStatus::Paid,
            'proof_disk' => 'local',
            'proof_path' => 'payment-proofs/1/proof.pdf',
            'proof_original_name' => 'proof.pdf',
        ]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->set('paymentTerms.0.description', 'DP 50% (revised)')
            ->call('save')
            ->assertHasNoErrors();

        $term->refresh();

        $this->assertSame(1, $deal->paymentTerms()->count(), 'The term is updated in place, not recreated.');
        $this->assertSame('DP 50% (revised)', $term->description);
        $this->assertSame(PaymentStatus::Paid, $term->status);
        $this->assertSame('payment-proofs/1/proof.pdf', $term->proof_path);
        Storage::disk('local')->assertExists('payment-proofs/1/proof.pdf');
        $this->assertDatabaseHas('activity_logs', ['deal_id' => $deal->id, 'action' => 'payment_term.updated']);
    }

    public function test_removing_a_term_deletes_it_with_its_proof_and_logs_it(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('payment-proofs/1/old.pdf', 'pdf');

        $deal = $this->draftWithItem();
        $keep = PaymentTerm::factory()->create(['deal_id' => $deal->id, 'description' => 'Keep']);
        $drop = PaymentTerm::factory()->create([
            'deal_id' => $deal->id,
            'description' => 'Drop',
            'proof_disk' => 'local',
            'proof_path' => 'payment-proofs/1/old.pdf',
        ]);

        $form = Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason');
        $index = collect($form->get('paymentTerms'))->search(fn (array $t): bool => $t['id'] === $drop->id);

        $form->call('removePaymentTerm', $index)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertModelExists($keep);
        $this->assertModelMissing($drop);
        Storage::disk('local')->assertMissing('payment-proofs/1/old.pdf');
        $this->assertDatabaseHas('activity_logs', ['deal_id' => $deal->id, 'action' => 'payment_term.deleted']);
    }

    public function test_new_rows_are_created_and_foreign_ids_are_not_hijacked(): void
    {
        $deal = $this->draftWithItem();
        $foreign = PaymentTerm::factory()->create(['description' => 'Other deal', 'amount' => 999]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')
            ->set('paymentTerms', [
                ['id' => null, 'description' => 'Brand new', 'due_date' => '2027-01-10', 'amount' => '100'],
                ['id' => $foreign->id, 'description' => 'Tampered', 'due_date' => '2027-02-10', 'amount' => '1'],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['Brand new', 'Tampered'], $deal->paymentTerms()->orderBy('id')->pluck('description')->all());
        $this->assertSame('Other deal', $foreign->fresh()->description);
        $this->assertEquals('999.00', $foreign->fresh()->amount);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function draftWithItem(array $attributes = []): Deal
    {
        $deal = Deal::factory()->create(['package_id' => null, ...$attributes]);
        $deal->items()->attach(Item::factory()->create()->id, ['is_addon' => true, 'quantity' => 1]);

        return $deal;
    }

    private function data(Deal $deal, string $finalPrice): DealData
    {
        return new DealData(
            doctorId: $deal->doctor_id,
            companyName: $deal->sponsor->company_name,
            picName: $deal->sponsor->pic_name,
            picContact: $deal->sponsor->pic_contact,
            packageId: $deal->package_id,
            finalPrice: $finalPrice,
            items: [],
            paymentTerms: [],
        );
    }
}
