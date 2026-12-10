<?php

namespace App\Livewire\Public;

use App\Models\Deal;
use App\Models\PaymentTerm;
use App\Models\User;
use App\Support\PublicAccess;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.public')]
class DoctorPortal extends Component
{
    public User $doctor;

    /** Mirrors the server-side session unlock; never trusted from the client. */
    #[Locked]
    public bool $unlocked = false;

    public string $code = '';

    public function mount(string $token): void
    {
        $this->doctor = User::doctors()->where('public_token', $token)->firstOrFail();

        $this->unlocked = PublicAccess::isUnlocked(PublicAccess::PORTAL);
    }

    public function unlock(): void
    {
        $this->validate(['code' => ['required', 'string']]);

        $result = PublicAccess::attempt(PublicAccess::PORTAL, $this->code);

        if ($result['ok']) {
            $this->unlocked = true;
            $this->reset('code');

            return;
        }

        $this->addError('code', $result['retryAfter'] > 0
            ? __('Too many attempts. Try again in :seconds seconds.', ['seconds' => $result['retryAfter']])
            : __('Incorrect access code.'));
    }

    /**
     * Download a transfer proof of one of this doctor's deals. Gated by the
     * server-side session unlock, never by the client-side `$unlocked` flag.
     */
    public function downloadProof(int $paymentTermId): StreamedResponse
    {
        abort_unless(PublicAccess::isUnlocked(PublicAccess::PORTAL), 403);

        $term = PaymentTerm::query()
            ->whereKey($paymentTermId)
            ->whereHas('deal', fn ($q) => $q->forDoctor($this->doctor->id))
            ->firstOrFail();

        return $term->downloadProof();
    }

    public function render(): View
    {
        // Re-checked every request: a changed access code locks the page again.
        $this->unlocked = PublicAccess::isUnlocked(PublicAccess::PORTAL);

        $deals = $this->unlocked
            ? Deal::query()->forDoctor($this->doctor->id)
                ->with(['sponsor', 'package', 'items', 'paymentTerms', 'materialDeadlines'])
                ->latest()
                ->get()
            : collect();

        return view('livewire.public.doctor-portal', ['deals' => $deals]);
    }
}
