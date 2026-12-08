<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Issuer details printed on invoices, kept in the `settings` table and
 * edited by J4U on Settings → Invoice. Nothing here is hardcoded business data.
 */
final class InvoiceSettings
{
    /** @var array<string, string> field => label */
    public const FIELDS = [
        'issuer_name' => 'Issuer name',
        'issuer_address' => 'Address',
        'issuer_npwp' => 'NPWP (optional)',
        'issuer_email' => 'Email',
        'issuer_phone' => 'Phone',
        'bank_idr' => 'Bank account for IDR payments',
        'bank_usd' => 'Bank account for USD payments',
        'signer_name' => 'Signer name',
        'signer_title' => 'Signer title',
        'footer_note' => 'Footer note (optional)',
    ];

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        $values = [];

        foreach (array_keys(self::FIELDS) as $field) {
            $values[$field] = (string) Setting::get(self::key($field), '');
        }

        return $values;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function save(array $values): void
    {
        foreach (array_keys(self::FIELDS) as $field) {
            $value = trim((string) ($values[$field] ?? ''));
            Setting::set(self::key($field), $value === '' ? null : $value);
        }
    }

    private static function key(string $field): string
    {
        return 'invoice.'.$field;
    }
}
