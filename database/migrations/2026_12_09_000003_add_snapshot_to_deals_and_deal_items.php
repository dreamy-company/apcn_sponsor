<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Snapshot of the catalog as it was when the deal was agreed, so editing a
     * master package or item never changes a deal that already exists.
     * Existing deals are backfilled from the current catalog (the price is the
     * catalog column of the deal's own currency — nothing is converted).
     */
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->string('package_name')->nullable()->after('package_id');
            $table->decimal('package_price', 15, 2)->nullable()->after('package_name');
        });

        Schema::table('deal_items', function (Blueprint $table) {
            $table->string('item_name')->nullable()->after('item_id');
            $table->decimal('unit_price', 15, 2)->nullable()->after('item_name');
            $table->boolean('requires_material')->nullable()->after('unit_price');
        });

        foreach (DB::table('deals')->get(['id', 'package_id', 'currency']) as $deal) {
            $priceColumn = $deal->currency === 'USD' ? 'price_usd' : 'default_price';

            if ($deal->package_id !== null) {
                $package = DB::table('packages')->where('id', $deal->package_id)->first(['name', $priceColumn]);

                if ($package !== null) {
                    DB::table('deals')->where('id', $deal->id)->update([
                        'package_name' => $package->name,
                        'package_price' => $package->{$priceColumn},
                    ]);
                }
            }

            foreach (DB::table('deal_items')->where('deal_id', $deal->id)->get(['id', 'item_id']) as $row) {
                $item = DB::table('items')->where('id', $row->item_id)->first(['name', 'requires_material', $priceColumn]);

                if ($item !== null) {
                    DB::table('deal_items')->where('id', $row->id)->update([
                        'item_name' => $item->name,
                        'unit_price' => $item->{$priceColumn},
                        'requires_material' => (bool) $item->requires_material,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('deal_items', function (Blueprint $table) {
            $table->dropColumn(['item_name', 'unit_price', 'requires_material']);
        });

        Schema::table('deals', function (Blueprint $table) {
            $table->dropColumn(['package_name', 'package_price']);
        });
    }
};
