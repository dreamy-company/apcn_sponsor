<?php

namespace Tests\Feature;

use App\Livewire\Public\DoctorPortal;
use App\Livewire\Public\SponsorReport;
use App\Livewire\Public\SponsorshipReport;
use App\Models\Deal;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\User;
use App\Support\PublicAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Phase 0 hardening: the access-code gate cannot be bypassed or brute-forced,
 * there is no self-registration, and every authenticated page is admin-only.
 */
class AccessHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('public_access_code', 'SECRET-CODE');
        Setting::set('report_public_token', 'rtok');
        RateLimiter::clear('public-unlock:127.0.0.1');
    }

    // ---- C1: the unlock flag cannot be set from the browser -----------------

    public function test_doctor_portal_unlock_flag_cannot_be_forced_by_the_client(): void
    {
        $doctor = User::factory()->doctor()->create();
        Deal::factory()->create(['doctor_id' => $doctor->id]);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(DoctorPortal::class, ['token' => $doctor->public_token])
            ->set('unlocked', true);
    }

    public function test_report_unlock_flags_cannot_be_forced_by_the_client(): void
    {
        $sponsor = Sponsor::factory()->create();

        foreach ([
            fn () => Livewire::test(SponsorshipReport::class, ['token' => 'rtok'])->set('unlocked', true),
            fn () => Livewire::test(SponsorReport::class, ['token' => 'rtok', 'sponsor' => $sponsor])->set('unlocked', true),
        ] as $attack) {
            try {
                $attack();
                $this->fail('A client update of the locked unlock flag must be rejected.');
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_plain_session_flag_is_not_enough_to_unlock(): void
    {
        // The legacy boolean flag must not grant access any more.
        session([PublicAccess::REPORT => true]);
        $sponsor = Sponsor::factory()->create(['company_name' => 'Hidden Corp']);
        Deal::factory()->create(['sponsor_id' => $sponsor->id]);

        Livewire::test(SponsorshipReport::class, ['token' => 'rtok'])
            ->assertSet('unlocked', false)
            ->assertDontSee('Hidden Corp');
    }

    // ---- S1: brute force and revocation --------------------------------------

    public function test_unlock_is_rate_limited_per_ip(): void
    {
        $doctor = User::factory()->doctor()->create();
        $portal = Livewire::test(DoctorPortal::class, ['token' => $doctor->public_token]);

        for ($i = 0; $i < PublicAccess::MAX_ATTEMPTS; $i++) {
            $portal->set('code', 'wrong-'.$i)->call('unlock')->assertHasErrors('code');
        }

        // Even the right code is refused while throttled.
        $portal->set('code', 'SECRET-CODE')
            ->call('unlock')
            ->assertHasErrors('code')
            ->assertSee('Too many attempts')
            ->assertSet('unlocked', false);
    }

    public function test_changing_the_access_code_locks_unlocked_sessions(): void
    {
        $doctor = User::factory()->doctor()->create();
        $deal = Deal::factory()->create(['doctor_id' => $doctor->id]);

        Livewire::test(DoctorPortal::class, ['token' => $doctor->public_token])
            ->set('code', 'SECRET-CODE')
            ->call('unlock')
            ->assertSet('unlocked', true)
            ->assertSee($deal->deal_number);

        Setting::set('public_access_code', 'NEW-CODE');

        Livewire::test(DoctorPortal::class, ['token' => $doctor->public_token])
            ->assertSet('unlocked', false)
            ->assertDontSee($deal->deal_number);
    }

    // ---- C2: no self-registration, admin-only app ----------------------------

    public function test_self_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Stranger', 'email' => 'stranger@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'stranger@example.com']);
    }

    public function test_a_non_admin_session_cannot_reach_any_authenticated_page(): void
    {
        $this->actingAs(User::factory()->doctor()->create(['email' => 'doc@example.com']));
        $deal = Deal::factory()->create();

        foreach ([
            route('dashboard'),
            route('deals.index'),
            route('deals.show', $deal),
            route('sponsors.index'),
            route('doctors.index'),
            route('catalog.items.index'),
            route('users.index'),
            route('profile.edit'),
            route('appearance.edit'),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_admin_still_reaches_the_app(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('deals.index'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
    }
}
