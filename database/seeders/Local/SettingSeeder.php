<?php

namespace Database\Seeders\Local;

use App\Models\Setting;
use App\Support\InvoiceSettings;
use Illuminate\Database\Seeder;

/**
 * settings: the public access code and the sponsorship report link.
 *
 *   access code   APCN2027
 *   report link   /report/local-report-token
 */
class SettingSeeder extends Seeder
{
    public const ACCESS_CODE = 'APCN2027';

    public const REPORT_TOKEN = 'local-report-token';

    public function run(): void
    {
        Setting::set('public_access_code', self::ACCESS_CODE);
        Setting::set('report_public_token', self::REPORT_TOKEN);

        // Invoice issuer — obviously fake dev data, replace in Settings → Invoice.
        InvoiceSettings::save([
            'issuer_name' => 'PT Contoh Penyelenggara (DEV)',
            'issuer_address' => "Jl. Contoh No. 1\nJakarta 10110\nIndonesia",
            'issuer_npwp' => '00.000.000.0-000.000',
            'issuer_email' => 'finance@example.test',
            'issuer_phone' => '+62 21 0000 0000',
            'bank_idr' => "Bank Contoh\nAcc. No. 000-000-0000\nPT Contoh Penyelenggara",
            'bank_usd' => "Bank Contoh (USD)\nAcc. No. 000-000-0001\nPT Contoh Penyelenggara\nSWIFT: CONTOHXX",
            'signer_name' => 'Nama Penandatangan',
            'signer_title' => 'Finance Manager',
            'footer_note' => 'DEV DATA — not a real invoice.',
        ]);
    }
}
