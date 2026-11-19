<?php

namespace App\Livewire\Public;

use App\Models\Setting;
use App\Services\SponsorshipReportService;
use App\Support\PublicAccess;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.public')]
class SponsorshipReport extends Component
{
    /** Mirrors the server-side session unlock; never trusted from the client. */
    #[Locked]
    public bool $unlocked = false;

    public string $code = '';

    #[Locked]
    public string $token = '';

    public function mount(string $token): void
    {
        $expected = Setting::get('report_public_token');

        abort_unless($expected !== null && $expected !== '' && hash_equals($expected, $token), 404);

        $this->token = $token;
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

    public function render(): View
    {
        // Re-checked every request: a changed access code locks the page again.
        $this->unlocked = PublicAccess::isUnlocked(PublicAccess::REPORT);

        return view('livewire.public.sponsorship-report', [
            'report' => $this->unlocked ? app(SponsorshipReportService::class)->report() : null,
        ]);
    }
}
