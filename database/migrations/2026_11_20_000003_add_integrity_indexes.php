<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unique (owner, item) pairs — duplicates were only prevented in code —
     * plus indexes on the status columns that lists and reports filter on.
     */
    public function up(): void
    {
        // Fail before any schema change if existing data would violate a
        // unique key, so nothing is half-applied and nothing is auto-deleted.
        foreach (['deal_items' => 'deal_id', 'package_item' => 'package_id', 'material_deadlines' => 'deal_id'] as $table => $owner) {
            $duplicates = DB::table($table)
                ->select($owner, 'item_id')
                ->groupBy($owner, 'item_id')
                ->havingRaw('COUNT(*) > 1')
                ->count();

            if ($duplicates > 0) {
                throw new RuntimeException("{$table} has {$duplicates} duplicate ({$owner}, item_id) pair(s); resolve them before migrating.");
            }
        }

        Schema::table('deal_items', function (Blueprint $table): void {
            $table->unique(['deal_id', 'item_id']);
        });

        Schema::table('package_item', function (Blueprint $table): void {
            $table->unique(['package_id', 'item_id']);
        });

        Schema::table('material_deadlines', function (Blueprint $table): void {
            $table->unique(['deal_id', 'item_id']);
            $table->index('status');
        });

        Schema::table('deals', function (Blueprint $table): void {
            $table->index('status');
        });

        Schema::table('payment_terms', function (Blueprint $table): void {
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('payment_terms', function (Blueprint $table): void {
            $table->dropIndex(['status']);
        });

        Schema::table('deals', function (Blueprint $table): void {
            $table->dropIndex(['status']);
        });

        Schema::table('material_deadlines', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropUnique(['deal_id', 'item_id']);
        });

        Schema::table('package_item', function (Blueprint $table): void {
            $table->dropUnique(['package_id', 'item_id']);
        });

        Schema::table('deal_items', function (Blueprint $table): void {
            $table->dropUnique(['deal_id', 'item_id']);
        });
    }
};
