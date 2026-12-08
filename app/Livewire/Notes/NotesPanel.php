<?php

namespace App\Livewire\Notes;

use App\Actions\Note\AddNoteAction;
use App\DTOs\Note\NoteData;
use App\Enums\NoteChannel;
use App\Enums\NoteSection;
use App\Models\Deal;
use App\Models\Note;
use App\Models\Sponsor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Mary\Traits\Toast;

/**
 * Append-only notes for one section of a deal, or for a sponsor. Notes are
 * never edited or deleted; adding one also writes a "note.added" ledger entry.
 */
class NotesPanel extends Component
{
    use Toast;

    /** How many notes show before "Show all". */
    public const PREVIEW = 3;

    /** Section value meaning "every section" (lists all, asks which on add). */
    public const ALL = 'all';

    #[Locked]
    public string $notableType = 'deal';

    #[Locked]
    public int $notableId = 0;

    #[Locked]
    public string $section = 'general';

    public bool $showForm = false;

    public bool $showAll = false;

    public string $body = '';

    public string $sourcePerson = '';

    public string $channel = '';

    /** Section for a new note when the panel shows every section. */
    public string $newSection = 'general';

    public function mount(Deal|Sponsor $notable, NoteSection|string $section = NoteSection::General): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->notableType = $notable instanceof Deal ? 'deal' : 'sponsor';
        $this->notableId = $notable->id;
        $this->section = match (true) {
            $section instanceof NoteSection => $section->value,
            $section === self::ALL => self::ALL,
            default => (NoteSection::tryFrom($section) ?? NoteSection::General)->value,
        };
    }

    public function save(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->validate([
            'body' => ['required', 'string', 'max:5000'],
            'sourcePerson' => ['nullable', 'string', 'max:255'],
            'channel' => ['nullable', Rule::enum(NoteChannel::class)],
            'newSection' => ['required', Rule::enum(NoteSection::class)],
        ]);

        $section = $this->isAll() ? $this->newSection : $this->section;

        app(AddNoteAction::class)->execute(
            $this->notable(),
            NoteData::fromInput($this->body, $section, $this->sourcePerson, $this->channel),
        );

        $this->reset(['body', 'sourcePerson', 'channel', 'showForm', 'newSection']);

        // Parent pages refresh their activity timeline.
        $this->dispatch('note-added');

        $this->success(__('Note added.'));
    }

    public function cancel(): void
    {
        $this->reset(['body', 'sourcePerson', 'channel', 'showForm', 'newSection']);
        $this->resetValidation();
    }

    public function render(): View
    {
        /** @var Collection<int, Note> $notes */
        $notes = $this->notable()->notes()
            ->when(! $this->isAll(), fn ($query) => $query->where('section', $this->section))
            ->with('user')
            ->latest('created_at')
            ->latest('id')
            ->get();

        return view('livewire.notes.notes-panel', [
            'notes' => $this->showAll ? $notes : $notes->take(self::PREVIEW),
            'total' => $notes->count(),
            'channels' => NoteChannel::options(),
            'sections' => array_map(
                fn (NoteSection $section): array => ['id' => $section->value, 'name' => __($section->label())],
                NoteSection::cases(),
            ),
            'all' => $this->isAll(),
        ]);
    }

    public function isAll(): bool
    {
        return $this->section === self::ALL;
    }

    protected function notable(): Deal|Sponsor
    {
        return $this->notableType === 'deal'
            ? Deal::findOrFail($this->notableId)
            : Sponsor::findOrFail($this->notableId);
    }
}
