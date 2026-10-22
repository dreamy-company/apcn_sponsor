<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('package_item', function (Blueprint $table): void {
            // Units of the item included in the tier. NULL = included but shared,
            // so it does not consume sellable inventory (e.g. shared T-Banner).
            $table->unsignedInteger('quantity')->nullable()->default(1)->after('item_id');
        });

        DB::table('package_item')->update(['quantity' => 1]);
    }

    public function down(): void
    {
        Schema::table('package_item', function (Blueprint $table): void {
            $table->dropColumn('quantity');
        });
    }
};
