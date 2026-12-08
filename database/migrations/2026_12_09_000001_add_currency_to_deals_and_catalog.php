<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Deals are priced in the currency of the sponsor proposal (IDR or USD),
     * never converted. The catalog carries both proposal prices: the existing
     * default_price (IDR) and a USD price.
     */
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table): void {
            $table->string('currency', 3)->default('IDR')->after('final_price');
        });

        Schema::table('packages', function (Blueprint $table): void {
            $table->decimal('price_usd', 15, 2)->nullable()->after('default_price');
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->decimal('price_usd', 15, 2)->nullable()->after('default_price');
        });
    }

    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table): void {
            $table->dropColumn('currency');
        });

        Schema::table('packages', function (Blueprint $table): void {
            $table->dropColumn('price_usd');
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn('price_usd');
        });
    }
};
