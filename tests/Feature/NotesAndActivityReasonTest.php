<?php

namespace Tests\Feature;

use App\Actions\Deal\FinalizeDealAction;
use App\Actions\Deal\MarkPaymentTermPaidAction;
use App\Actions\Note\AddNoteAction;
use App\DTOs\Activity\ActivityContext;
use App\DTOs\Note\NoteData;
use App\Enums\DealStatus;
use App\Enums\NoteChannel;
use App\Enums\NoteSection;
use App\Enums\PaymentStatus;
use App\Exceptions\MissingActivityReasonException;
use App\Livewire\DealForm;
use App\Livewire\DealList;
use App\Livewire\DealShow;
use App\Livewire\Notes\NotesPanel;
use App\Livewire\Public\DoctorPortal;
use App\Livewire\Sponsors\SponsorShow;
use App\Models\ActivityLog;
use App\Models\Deal;
use App\Models\Item;
use App\Models\MaterialDeadline;
use App\Models\Note;
use App\Models\PaymentTerm;
use App\Models\Setting;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class NotesAndActivityReasonTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->j4u()->create();
        $this->actingAs($this->admin);
    }

    // ── Notes ────────────────────────────────────────────────────────────

    public function test_admin_can_add_a_note_to_a_deal_section_and_it_is_logged(): void
    {
        $deal = Deal::factory()->create();

        Livewire::test(NotesPanel::class, ['notable' => $deal, 'section' => 'payments'])
            ->set('body', 'Sponsor wants 4 terms instead of 2.')
            ->set('sourcePerson', 'Dr. Oriza')
            ->set('channel', 'whatsapp')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('note-added')
            ->assertSee('Sponsor wants 4 terms instead of 2.')
            ->assertSee('Dr. Oriza via WhatsApp');

        $note = Note::sole();
        $this->assertTrue($note->notable->is($deal));
        $this->assertSame(NoteSection::Payments, $note->section);
        $this->assertSame(NoteChannel::WhatsApp, $note->channel);
        $this->assertSame($this->admin->id, $note->user_id);

        $log = ActivityLog::where('action', 'note.added')->sole();
        $this->assertSame($deal->id, $log->deal_id);
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('Sponsor wants 4 terms instead of 2.', $log->reason);
        $this->assertSame('Dr. Oriza', $log->source_person);
        $this->assertSame(NoteChannel::WhatsApp, $log->channel);
        $this->assertSame(NoteSection::Payments, $log->section());
    }

    public function test_notes_are_listed_per_section(): void
    {
        $deal = Deal::factory()->create();
        $add = app(AddNoteAction::class);
        $add->execute($deal, new NoteData('About items', NoteSection::Items));
        $add->execute($deal, new NoteData('About materials', NoteSection::Materials));

        Livewire::test(NotesPanel::class, ['notable' => $deal, 'section' => 'items'])
            ->assertSee('About items')
            ->assertDontSee('About materials');
    }

    public function test_admin_can_add_a_note_to_a_sponsor(): void
    {
        $deal = Deal::factory()->create();
        $sponsor = $deal->sponsor;

        Livewire::test(NotesPanel::class, ['notable' => $sponsor])
            ->set('body', 'Dokter A gave sponsor X, Dokter B supports Y.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Note::sole()->notable->is($sponsor));

        $log = ActivityLog::where('action', 'note.added')->sole();
        $this->assertNull($log->deal_id);
        $this->assertSame($sponsor->id, $log->sponsor_id);

        Livewire::test(SponsorShow::class, ['sponsor' => $sponsor])
            ->assertSee('Dokter A gave sponsor X, Dokter B supports Y.');
    }

    public function test_an_empty_note_is_rejected(): void
    {
        $deal = Deal::factory()->create();

        Livewire::test(NotesPanel::class, ['notable' => $deal])
            ->set('body', '   ')
            ->call('save')
            ->assertHasErrors('body');

        $this->assertSame(0, Note::count());
    }

    public function test_notes_are_append_only(): void
    {
        $this->assertFalse(method_exists(NotesPanel::class, 'delete'));
        $this->assertFalse(method_exists(NotesPanel::class, 'update'));
        $this->assertFalse(method_exists(NotesPanel::class, 'edit'));
    }

    public function test_note_target_cannot_be_swapped_by_the_client(): void
    {
        $deal = Deal::factory()->create();
        $other = Deal::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(NotesPanel::class, ['notable' => $deal])
            ->set('notableId', $other->id);
    }

    // ── Required reason ──────────────────────────────────────────────────

    public function test_a_blank_reason_cannot_be_built(): void
    {
        $this->expectException(MissingActivityReasonException::class);

        new ActivityContext('   ');
    }

    public function test_finalize_without_a_reason_is_refused(): void
    {
        $deal = Deal::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->call('finalize')
            ->assertHasErrors('reason');

        $this->assertSame(DealStatus::Draft, $deal->fresh()?->status);
    }

    public function test_finalize_through_the_modal_records_reason_and_source(): void
    {
        $deal = Deal::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->call('askReason', 'finalize')
            ->assertSet('showReasonModal', true)
            ->set('reason', 'Agreement confirmed')
            ->set('reasonSource', 'Dr. Oriza')
            ->set('reasonChannel', 'whatsapp')
            ->call('confirmReason')
            ->assertHasNoErrors()
            ->assertSet('showReasonModal', false)
            ->assertSet('reason', '');

        $this->assertSame(DealStatus::Finalized, $deal->fresh()?->status);

        $log = ActivityLog::where('deal_id', $deal->id)->where('action', 'deal.updated')->latest('id')->firstOrFail();
        $this->assertSame('finalized', $log->details['status']['new']);
        $this->assertSame('Agreement confirmed', $log->reason);
        $this->assertSame('Dr. Oriza', $log->source_person);
        $this->assertSame(NoteChannel::WhatsApp, $log->channel);
        $this->assertSame($this->admin->id, $log->user_id);
    }

    public function test_the_reason_reaches_entries_written_by_observers_and_listeners(): void
    {
        $item = Item::factory()->withMaterial()->create();
        $deal = Deal::factory()->create();
        $deal->items()->attach($item->id, ['quantity' => 1]);

        app(FinalizeDealAction::class)->execute($deal, new ActivityContext('Signed today'));

        // The checklist generated by the DealFinalized listener carries it too.
        $log = ActivityLog::where('deal_id', $deal->id)->where('action', 'material_deadline.created')->sole();
        $this->assertSame('Signed today', $log->reason);
    }

    public function test_the_reason_does_not_leak_into_later_entries(): void
    {
        $term = PaymentTerm::factory()->create();

        app(MarkPaymentTermPaidAction::class)->execute($term, new ActivityContext('Transfer received'));

        $this->assertNull(ActivityLogger::currentContext());

        $term->update(['description' => 'Renamed']);

        $this->assertNull(ActivityLog::where('action', 'payment_term.updated')->latest('id')->firstOrFail()->reason);
    }

    public function test_marking_paid_requires_a_reason(): void
    {
        $term = PaymentTerm::factory()->create(['status' => PaymentStatus::Pending]);

        Livewire::test(DealShow::class, ['deal' => $term->deal])
            ->call('markPaymentPaid', $term->id)
            ->assertHasErrors('reason');

        $this->assertSame(PaymentStatus::Pending, $term->fresh()?->status);
    }

    public function test_material_due_date_change_goes_through_the_modal(): void
    {
        $deadline = MaterialDeadline::factory()->create(['due_date' => null]);

        Livewire::test(DealShow::class, ['deal' => $deadline->deal])
            ->call('askReason', 'setMaterialDueDate', $deadline->id, '2027-03-01')
            ->set('reason', 'Agreed with the sponsor')
            ->call('confirmReason')
            ->assertHasNoErrors();

        $this->assertSame('2027-03-01', $deadline->fresh()?->due_date?->format('Y-m-d'));
        $this->assertSame(
            'Agreed with the sponsor',
            ActivityLog::where('action', 'material_deadline.updated')->latest('id')->firstOrFail()->reason,
        );
    }

    public function test_cancelling_the_modal_changes_nothing(): void
    {
        $deal = Deal::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->call('askReason', 'finalize')
            ->call('cancelReason')
            ->assertSet('showReasonModal', false)
            ->assertSet('pendingAction', '')
            ->assertSet('reasonRevision', 1);

        $this->assertSame(DealStatus::Draft, $deal->fresh()?->status);
    }

    public function test_only_whitelisted_actions_can_be_run_through_the_modal(): void
    {
        $deal = Deal::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->call('askReason', 'render')
            ->assertStatus(404);
    }

    public function test_editing_a_deal_requires_a_reason_but_creating_does_not(): void
    {
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach(Item::factory()->create()->id, ['is_addon' => true, 'quantity' => 1]);

        Livewire::test(DealForm::class, ['deal' => $deal])
            ->call('goToStep', 4)
            ->call('save')
            ->assertHasErrors('reason')
            ->assertSet('currentStep', 4)
            ->assertNoRedirect();

        Livewire::test(DealForm::class, ['deal' => $deal])
            ->set('finalPrice', '123456789')
            ->set('reason', 'Sponsor changed the package')
            ->set('reasonSource', 'Dr. Oriza')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(ActivityLog::where('deal_id', $deal->id)
            ->where('action', 'deal.updated')
            ->where('reason', 'Sponsor changed the package')
            ->where('source_person', 'Dr. Oriza')
            ->exists());
    }

    public function test_the_deal_page_shows_reasons_and_can_filter_the_timeline(): void
    {
        $deal = Deal::factory()->create();
        $term = PaymentTerm::factory()->create(['deal_id' => $deal->id]);

        app(MarkPaymentTermPaidAction::class)->execute($term, new ActivityContext('Paid via BCA', 'Finance', NoteChannel::Email));
        app(AddNoteAction::class)->execute($deal, new NoteData('Items look fine', NoteSection::Items));

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->assertSee('Paid via BCA')
            ->assertSee('Finance via Email')
            ->assertSee('Payment term updated')
            ->set('logSection', 'items')
            ->assertSee('Items look fine')
            ->assertDontSee('Paid via BCA');
    }

    public function test_reasons_and_notes_are_not_shown_on_the_public_portal(): void
    {
        Setting::set('public_access_code', 'SECRET1');
        $deal = Deal::factory()->create();
        app(AddNoteAction::class)->execute($deal, new NoteData('Internal: discount negotiated', NoteSection::General));
        app(FinalizeDealAction::class)->execute($deal, new ActivityContext('Internal reason XYZ'));

        auth()->logout();

        Livewire::test(DoctorPortal::class, ['token' => $deal->doctor->public_token])
            ->set('code', 'SECRET1')
            ->call('unlock')
            ->assertSet('unlocked', true)
            ->assertDontSee('Internal: discount negotiated')
            ->assertDontSee('Internal reason XYZ');
    }

    public function test_a_sponsor_with_notes_is_not_deleted_when_its_last_deal_moves_away(): void
    {
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach(Item::factory()->create()->id, ['is_addon' => true, 'quantity' => 1]);
        $oldSponsor = $deal->sponsor;
        app(AddNoteAction::class)->execute($oldSponsor, new NoteData('Long-time partner'));

        Livewire::test(DealForm::class, ['deal' => $deal])
            ->set('companyName', 'PT Baru Sekali')
            ->set('reason', 'Company renamed')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNotNull($oldSponsor->fresh());
        $this->assertSame(1, $oldSponsor->notes()->count());
    }

    // ── Deal list ────────────────────────────────────────────────────────

    public function test_the_deal_list_shows_note_count_and_latest_note(): void
    {
        $deal = Deal::factory()->create();
        $add = app(AddNoteAction::class);
        $add->execute($deal, new NoteData('First contact', NoteSection::General));
        $add->execute($deal, new NoteData('Dr. Oriza: sponsor wants 4 terms', NoteSection::Payments));

        $this->get(route('deals.index'))
            ->assertOk()
            ->assertSee('Dr. Oriza: sponsor wants 4 terms')
            ->assertDontSee('First contact');
    }

    public function test_notes_can_be_read_and_added_from_the_deal_list(): void
    {
        $deal = Deal::factory()->create();
        app(AddNoteAction::class)->execute($deal, new NoteData('About materials', NoteSection::Materials));

        Livewire::test(DealList::class)
            ->call('openNotes', $deal->id)
            ->assertSet('showNotesModal', true)
            ->assertSet('notesDealId', $deal->id);

        // The modal's panel lists every section and asks which one on add.
        Livewire::test(NotesPanel::class, ['notable' => $deal, 'section' => 'all'])
            ->assertSee('About materials')
            ->set('body', 'Logo received on Drive')
            ->set('newSection', 'assets')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Logo received on Drive');

        $this->assertSame(NoteSection::Assets, Note::where('body', 'Logo received on Drive')->sole()->section);
    }

    public function test_opening_notes_of_an_unknown_deal_fails(): void
    {
        Livewire::test(DealList::class)
            ->call('openNotes', 999999)
            ->assertStatus(404);
    }
}
