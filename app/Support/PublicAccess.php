<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The single source of truth for the public access-code gate (doctor portal
 * and sponsorship report).
 *
 * - The unlock lives in the server-side session, never in a client-writable
 *   Livewire property.
 * - The session stores a hash of the code that was entered, so changing the
 *   access code immediately locks every previously unlocked session.
 * - Attempts are rate limited per IP to stop brute-forcing the code.
 */
class PublicAccess
{
    public const PORTAL = 'public_portal_unlocked';

    public const REPORT = 'public_report_unlocked';

    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    /**
     * Whether the current session has unlocked the given gate with the
     * currently configured access code.
     */
    public static function isUnlocked(string $gate): bool
    {
        $current = self::currentHash();
        $stored = session($gate);

        return $current !== null && is_string($stored) && hash_equals($current, $stored);
    }

    /**
     * Try to unlock a gate with a submitted code.
     *
     * @return array{ok: bool, retryAfter: int} retryAfter > 0 when throttled
     */
    public static function attempt(string $gate, string $code): array
    {
        $key = 'public-unlock:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return ['ok' => false, 'retryAfter' => RateLimiter::availableIn($key)];
        }

        $expected = (string) Setting::get('public_access_code', '');

        if ($expected !== '' && hash_equals($expected, $code)) {
            RateLimiter::clear($key);
            session([$gate => self::hash($expected)]);

            return ['ok' => true, 'retryAfter' => 0];
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        return ['ok' => false, 'retryAfter' => 0];
    }

    private static function currentHash(): ?string
    {
        $code = (string) Setting::get('public_access_code', '');

        return $code === '' ? null : self::hash($code);
    }

    private static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
