<?php

namespace Database\Seeders\Local;

use App\Actions\Deal\StoreDealAssetAction;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * deal_assets: a logo and a company profile for each of the first five deals
 * (skipped when that deal already has assets), stored on the private disk through the same action as
 * the upload form (random stored name, activity log entry).
 */
class DealAssetSeeder extends Seeder
{
    public function run(StoreDealAssetAction $store): void
    {
        $deals = Deal::query()
            ->with('sponsor')
            ->withCount('assets')
            ->orderBy('id')
            ->limit(5)
            ->get();

        // Shown as the uploader on the deal page.
        $uploader = User::where('email', LocalUserSeeder::ADMIN_EMAIL)->first()?->id;

        foreach ($deals as $deal) {
            if ($deal->assets_count > 0) {
                continue;
            }

            $company = $deal->sponsor->company_name;
            $slug = Str::slug($company);

            $store->execute(
                $deal,
                UploadedFile::fake()->createWithContent("logo-{$slug}.png", LocalFiles::png()),
                $uploader,
                "Logo {$company}",
            );

            $store->execute(
                $deal,
                UploadedFile::fake()->createWithContent("company-profile-{$slug}.pdf", LocalFiles::pdf("Company profile {$company}")),
                $uploader,
            );
        }
    }
}
