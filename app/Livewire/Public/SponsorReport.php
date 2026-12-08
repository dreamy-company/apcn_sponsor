<?php

namespace App\Livewire\Public;

use App\Enums\Currency;
use App\Models\Deal;
use App\Models\Package;
use App\Models\PaymentTerm;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Support\Money;
use App\Support\PublicAccess;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.public')]
class SponsorReport extends Component
{
    public Sponsor $sponsor;

    #[Locked]
    public string $token = '';

    /** Mirrors the server-side session unlock; never trusted from the client. */
    #[Locked]
    public bool $unlocked = false;

    public string $code = '';

    public function mount(string $token, Sponsor $sponsor): void
    {
        $expected = Setting::get('report_public_token');

        abort_unless($expected !== null && $expected !== '' && hash_equals($expected, $token), 404);

        $this->token = $token;
        $this->sponsor = $sponsor;
        $this->unlocked = PublicAccess::isUnlocked(PublicAccess::REPORT);
    }

    public function unlock(): void
    {
        $this->validate(['code' => ['required', 'string']]);

        $result = PublicAccess::attempt(PublicAccess::REPORT, $this->code);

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
     * Download a transfer proof of one of this sponsor's deals. Gated by the
     * server-side session unlock, never by the client-side `$unlocked` flag.
     */
    public function downloadProof(int $paymentTermId): StreamedResponse
    {
        abort_unless(PublicAccess::isUnlocked(PublicAccess::REPORT), 403);

        $term = PaymentTerm::query()
            ->whereKey($paymentTermId)
            ->whereHas('deal', fn ($q) => $q->where('sponsor_id', $this->sponsor->id))
            ->firstOrFail();

        return $term->downloadProof();
    }

    public function render(): View
    {
        // Re-checked every request: a changed access code locks the page again.
        $this->unlocked = PublicAccess::isUnlocked(PublicAccess::REPORT);

        $deals = $this->unlocked
            ? $this->sponsor->deals()
                ->with(['sponsor', 'package', 'items', 'paymentTerms', 'materialDeadlines'])
                ->latest()
                ->get()
            : collect();

        return view('livewire.public.sponsor-report', [
            'deals' => $deals,
            'totalValue' => Money::formatTotals(Money::totals($deals, fn (Deal $d): string => $d->final_price, fn (Deal $d): Currency => $d->currency)),
            'topPackage' => $deals->map(fn (Deal $deal): ?Package => $deal->package)->filter()
                ->sortByDesc(fn (Package $package): float => (float) $package->default_price)->first(),
        ]);
    }
}
