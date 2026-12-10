<?php

namespace App\Livewire;

use App\Enums\DealStatus;
use App\Models\Deal;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class DealList extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    /** Deal whose notes are open in the modal. */
    public ?int $notesDealId = null;

    public bool $showNotesModal = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);
    }

    public function openNotes(int $dealId): void
    {
        $this->notesDealId = Deal::findOrFail($dealId)->id;
        $this->showNotesModal = true;
    }

    public function closeNotes(): void
    {
        $this->showNotesModal = false;
        $this->notesDealId = null;
    }

    /**
     * Re-render so the row's note count and latest note follow.
     */
    #[On('note-added')]
    public function refreshNotes(): void {}

    public function render(): View
    {
        $query = Deal::query()
            ->with(['sponsor', 'doctor', 'coDoctors', 'package', 'latestNote'])
            ->withCount('notes')
            ->when($this->search !== '', fn ($q) => $q->whereHas('sponsor', fn ($s) => $s->where('company_name', 'like', '%'.$this->search.'%')))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->latest();

        return view('livewire.deal-list', [
            'deals' => $query->get(),
            'statuses' => DealStatus::cases(),
            'notesDeal' => $this->notesDealId !== null ? Deal::with('sponsor')->find($this->notesDealId) : null,
        ]);
    }
}
