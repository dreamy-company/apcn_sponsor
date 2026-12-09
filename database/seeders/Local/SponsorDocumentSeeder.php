<?php

namespace Database\Seeders\Local;

use App\Actions\Sponsor\StoreSponsorDocumentAction;
use App\Enums\SponsorDocumentType;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * sponsor_documents: a Letter of Agreement for every sponsor with a finalized
 * deal, plus another supporting document for some. Tiny valid files on the
 * private disk. Skips sponsors that already have documents.
 */
class SponsorDocumentSeeder extends Seeder
{
    public function run(StoreSponsorDocumentAction $store): void
    {
        $uploader = User::where('email', LocalUserSeeder::ADMIN_EMAIL)->value('id');

        $sponsors = Sponsor::query()
            ->whereHas('deals', fn ($q) => $q->where('status', 'finalized'))
            ->withCount('documents')
            ->orderBy('id')
            ->get();

        foreach ($sponsors as $index => $sponsor) {
            if ($sponsor->documents_count > 0) {
                continue;
            }

            $slug = Str::slug($sponsor->company_name);

            $store->store(
                $sponsor,
                UploadedFile::fake()->createWithContent("loa-{$slug}.pdf", LocalFiles::pdf("Letter of Agreement - {$sponsor->company_name} (DEV)")),
                SponsorDocumentType::LetterOfAgreement,
                "Letter of Agreement {$sponsor->company_name}",
                $uploader,
            );

            if ($index % 2 === 0) {
                $store->store(
                    $sponsor,
                    UploadedFile::fake()->createWithContent("npwp-{$slug}.png", LocalFiles::png()),
                    SponsorDocumentType::Other,
                    'NPWP',
                    $uploader,
                );
            }
        }
    }
}
