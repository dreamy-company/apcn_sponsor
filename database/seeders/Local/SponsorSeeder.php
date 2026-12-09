<?php

namespace Database\Seeders\Local;

use App\Models\Sponsor;
use App\Support\ContactInfo;
use Illuminate\Database\Seeder;

/**
 * sponsors: companies resolved by normalized name (Sponsor::forCompanyName),
 * the same way the deal form does. The last one has no deals yet.
 */
class SponsorSeeder extends Seeder
{
    /** @var list<array{company_name: string, pic_name: string, pic_contact: string}> */
    public const SPONSORS = [
        ['company_name' => 'PT Pharma Sejahtera', 'pic_name' => 'Rina Wijaya', 'pic_contact' => '+62 812 9000 1000'],
        ['company_name' => 'PT Medika Nusantara', 'pic_name' => 'Agus Salim', 'pic_contact' => 'agus@medika.test'],
        ['company_name' => 'PT Kalbe Sehat Abadi', 'pic_name' => 'Dewi Kartika', 'pic_contact' => '+62 813 9100 2000'],
        ['company_name' => 'PT Biofarma Indah', 'pic_name' => 'Yusuf Hakim', 'pic_contact' => '+62 811 9200 3000'],
        ['company_name' => 'PT Cardio Devices Indonesia', 'pic_name' => 'Linda Hartono', 'pic_contact' => 'linda@cardio.test'],
        ['company_name' => 'PT Neuro Care', 'pic_name' => 'Bayu Saputra', 'pic_contact' => '+62 857 9300 4000'],
        ['company_name' => 'PT Global Diagnostik', 'pic_name' => 'Citra Lestari', 'pic_contact' => '+62 812 9400 5000'],
        ['company_name' => 'PT Prospek Farma', 'pic_name' => 'Taufik Hidayat', 'pic_contact' => '+62 821 9500 6000'],
        ['company_name' => 'Global Renal Pharma Ltd', 'pic_name' => 'Sarah Thompson', 'pic_contact' => 'sarah@globalrenal.test'],
        ['company_name' => 'Asia Dialysis Devices Pte Ltd', 'pic_name' => 'Kenji Tan', 'pic_contact' => '+65 8123 4567'],
    ];

    public function run(): void
    {
        foreach (self::SPONSORS as $data) {
            $sponsor = Sponsor::forCompanyName($data['company_name']);
            $sponsor->fill([
                ...$data,
                // Stored the way the deal form stores it ("+62…" or a lowercased email).
                'pic_contact' => ContactInfo::normalizeContact($data['pic_contact']) ?? $data['pic_contact'],
            ]);
            $sponsor->save();
        }
    }
}
