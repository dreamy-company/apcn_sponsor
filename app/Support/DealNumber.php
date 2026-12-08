<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Deal numbers: APCN-<year>-<month>-NNN, e.g. APCN-2026-12-001. NNN restarts
 * at 001 every month (and grows past 999 if ever needed).
 *
 * The counter lives in `deal_number_sequences`, one row per month, read under
 * a row lock — so concurrent creates are serialized and never get the same
 * number. deals.deal_number is also unique as a final guard. The month is
 * taken in the business timezone (config app.business_timezone, WIB).
 */
final class DealNumber
{
    public const PREFIX = 'APCN';

    /**
     * Reserve the next number for the month of $at. Must run inside a transaction.
     */
    public static function next(?CarbonInterface $at = null): string
    {
        $period = self::period($at ?? now());

        DB::table('deal_number_sequences')->insertOrIgnore(['period' => $period, 'last_number' => 0]);

        $last = (int) DB::table('deal_number_sequences')
            ->where('period', $period)
            ->lockForUpdate()
            ->value('last_number');

        $number = $last + 1;

        DB::table('deal_number_sequences')->where('period', $period)->update(['last_number' => $number]);

        return self::format($period, $number);
    }

    /**
     * "2026-12" in the business timezone.
     */
    public static function period(CarbonInterface $at): string
    {
        return $at->copy()->setTimezone(self::timezone())->format('Y-m');
    }

    public static function format(string $period, int $number): string
    {
        return self::PREFIX.'-'.$period.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }

    public static function timezone(): string
    {
        $timezone = config('app.business_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'Asia/Jakarta';
    }
}
