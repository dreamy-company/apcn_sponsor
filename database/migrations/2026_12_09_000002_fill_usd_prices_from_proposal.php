<?php

use App\Support\ProposalUsdPrices;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * USD prices exactly as printed in the sponsorship proposal
     * (APCN2027 Sponsorship Packages V3022, pp. 8 and 16). Typed in, never
     * converted from IDR. Only fills a USD price that is still empty, so a
     * price already set by J4U is never overwritten.
     */
    public function up(): void
    {
        foreach (ProposalUsdPrices::PACKAGES as $name => $usd) {
            DB::table('packages')->where('name', $name)->whereNull('price_usd')->update(['price_usd' => $usd]);
        }

        foreach (ProposalUsdPrices::ITEMS as $name => $usd) {
            DB::table('items')->where('name', $name)->whereNull('price_usd')->update(['price_usd' => $usd]);
        }
    }

    public function down(): void
    {
        // Data only: prices may have been edited since; leave them.
    }
};
