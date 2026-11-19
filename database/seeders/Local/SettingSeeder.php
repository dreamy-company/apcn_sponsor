<?php

namespace Database\Seeders\Local;

use App\Models\Setting;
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
    }
}
