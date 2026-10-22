<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deal_items', function (Blueprint $table): void {
            // Units delivered on this deal line. NULL = shared benefit that does
            // not consume item quota.
            $table->unsignedInteger('quantity')->nullable()->default(1)->after('custom_price');
        });

        DB::table('deal_items')->update(['quantity' => 1]);
    }

    public function down(): void
    {
        Schema::table('deal_items', function (Blueprint $table): void {
            $table->dropColumn('quantity');
        });
    }
};
