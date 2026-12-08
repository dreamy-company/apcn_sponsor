<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When the deal was finalized (date + time). Existing finalized deals are
     * backfilled from their ledger entry (status draft → finalized), else
     * from their last update.
     */
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->timestamp('finalized_at')->nullable()->after('status');
        });

        foreach (DB::table('deals')->where('status', 'finalized')->get(['id', 'updated_at']) as $deal) {
            $loggedAt = DB::table('activity_logs')
                ->where('deal_id', $deal->id)
                ->where('action', 'deal.updated')
                ->where('details', 'like', '%"status"%finalized%')
                ->orderBy('id')
                ->value('created_at');

            DB::table('deals')->where('id', $deal->id)->update(['finalized_at' => $loggedAt ?? $deal->updated_at]);
        }
    }

    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->dropColumn('finalized_at');
        });
    }
};
