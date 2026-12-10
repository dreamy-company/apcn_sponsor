<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Timestamps are stored in UTC; people read them in the business timezone
 * (WIB, config app.business_timezone): "09 Dec 2026 14:05".
 */
final class BusinessTime
{
    public static function format(?CarbonInterface $at, string $format = 'd M Y H:i'): string
    {
        if ($at === null) {
            return '—';
        }

        return $at->copy()->setTimezone(DealNumber::timezone())->translatedFormat($format);
    }
}
