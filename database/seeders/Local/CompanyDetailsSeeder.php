<?php

namespace Database\Seeders\Local;

use App\Actions\Sponsor\UpdateCompanyDetailsAction;
use App\Actions\Sponsor\UpdateSponsorDriveLinkAction;
use App\DTOs\Sponsor\CompanyDetailsData;
use App\Models\Sponsor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * sponsors (legal data, Google Drive link), sponsor_emails, sponsor_contacts:
 * fake company details for every sponsor except the last one (left empty so
 * the "—" state is covered). Skips sponsors that already have emails.
 */
class CompanyDetailsSeeder extends Seeder
{
    public function run(UpdateCompanyDetailsAction $details, UpdateSponsorDriveLinkAction $drive): void
    {
        $sponsors = Sponsor::query()->withCount('emails')->orderBy('id')->get();

        foreach ($sponsors->slice(0, max(0, $sponsors->count() - 1)) as $index => $sponsor) {
            if ($sponsor->emails_count > 0) {
                continue;
            }

            $domain = Str::slug(Str::of($sponsor->company_name)->replace(['PT ', 'Ltd', 'Pte'], '')->trim()->toString()).'.test';

            $details->execute($sponsor, CompanyDetailsData::fromInput(
                legalName: $sponsor->company_name,
                address: 'Jl. Contoh Raya No. '.($index + 10)."\nJakarta Selatan 12950\nIndonesia",
                npwp: sprintf('01.%03d.456.7-890.000', $index + 1),
                billingAddress: $index % 2 === 0 ? 'Finance Dept., Gedung Contoh Lt. '.($index + 3)."\nJakarta 10220" : null,
                notes: $index % 3 === 0 ? 'Invoice to be sent to finance and marketing.' : null,
                emails: [
                    ['email' => "finance@{$domain}", 'label' => 'Finance'],
                    ['email' => "marketing@{$domain}", 'label' => 'Marketing'],
                    ...($index % 2 === 0 ? [['email' => "procurement@{$domain}", 'label' => 'Procurement']] : []),
                ],
                contacts: [
                    ['name' => $sponsor->pic_name, 'position' => 'Product Manager', 'phone' => $sponsor->pic_contact, 'email' => "pic@{$domain}"],
                    ['name' => 'Finance Contact '.($index + 1), 'position' => 'Finance Officer', 'phone' => sprintf('+6281200%05d', $index + 1), 'email' => "finance@{$domain}"],
                ],
            ));

            if ($index % 2 === 0) {
                $drive->execute($sponsor, 'https://drive.google.com/drive/folders/DEV-'.Str::upper(Str::random(12)));
            }
        }
    }
}
