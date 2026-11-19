<?php

namespace App\Support;

/**
 * Phone numbers and the "phone or email" PIC contact.
 *
 * Phones are stored in one shape, "+6281234567890", whatever was typed
 * ("0812 3456 7890", "62-812-3456-7890", "+62 812 3456 7890"), and shown as
 * "+62 812-3456-7890". Values saved before this format existed are shown
 * formatted when they parse as a phone, otherwise as they are.
 */
final class ContactInfo
{
    /** E.164 allows at most 15 digits; 8 is a short local landline with area code. */
    public const MIN_DIGITS = 8;

    public const MAX_DIGITS = 15;

    public static function isEmail(string $value): bool
    {
        return str_contains($value, '@');
    }

    /**
     * "+<country><number>" or null when it is not a phone number (letters,
     * too short or too long). A leading 0 is treated as Indonesian (+62).
     */
    public static function normalizePhone(string $value): ?string
    {
        $value = trim($value);

        // Separators people type or paste: spaces, dashes, dots, parentheses.
        $compact = preg_replace('/[\s\-.()]/u', '', $value) ?? '';

        if (! preg_match('/^\+?\d+$/', $compact)) {
            return null;
        }

        $digits = ltrim($compact, '+');

        if (! str_starts_with($compact, '+')) {
            $digits = match (true) {
                str_starts_with($digits, '0') => '62'.substr($digits, 1),
                str_starts_with($digits, '8') => '62'.$digits,   // "812…" without the 0
                default => $digits,                               // already "62…" or another country code
            };
        }

        $length = strlen($digits);

        return $length >= self::MIN_DIGITS && $length <= self::MAX_DIGITS ? '+'.$digits : null;
    }

    /** Email (lowercased) or normalized phone; null when it is neither. */
    public static function normalizeContact(string $value): ?string
    {
        $value = trim($value);

        if (self::isEmail($value)) {
            return filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? mb_strtolower($value) : null;
        }

        return self::normalizePhone($value);
    }

    /** "+6281234567890" → "+62 812-3456-7890"; anything else unchanged. */
    public static function display(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (self::isEmail($value)) {
            return $value;
        }

        $phone = self::normalizePhone($value);

        if ($phone === null) {
            return $value;
        }

        if (! str_starts_with($phone, '+62')) {
            return $phone;
        }

        // Operator prefix, then the rest in two even halves: 812-3456-7890, 812-345-678.
        $local = substr($phone, 3);
        $rest = substr($local, 3);
        $half = (int) ceil(strlen($rest) / 2);
        $groups = array_filter([substr($local, 0, 3), substr($rest, 0, $half), substr($rest, $half)], fn (string $g): bool => $g !== '');

        return '+62 '.implode('-', $groups);
    }
}
