<?php

use App\Support\DealNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Monthly counters for APCN-YYYY-MM-NNN, then renumber existing deals in
     * creation order (oldest first, per month). The old number is kept in the
     * activity log of each deal.
     */
    public function up(): void
    {
        Schema::create('deal_number_sequences', function (Blueprint $table) {
            $table->string('period', 7)->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        $counters = [];
        $now = now();

        $deals = DB::table('deals')->orderBy('created_at')->orderBy('id')->get(['id', 'deal_number', 'created_at']);

        foreach ($deals as $deal) {
            if (str_starts_with((string) $deal->deal_number, DealNumber::PREFIX.'-')) {
                continue;
            }

            $period = DealNumber::period(Carbon::parse($deal->created_at ?? $now, 'UTC'));
            $counters[$period] = ($counters[$period] ?? 0) + 1;
            $number = DealNumber::format($period, $counters[$period]);

            DB::table('deals')->where('id', $deal->id)->update(['deal_number' => $number]);

            DB::table('activity_logs')->insert([
                'deal_id' => $deal->id,
                'user_id' => null,
                'action' => 'deal.renumbered',
                'details' => json_encode(['deal_number' => ['old' => $deal->deal_number, 'new' => $number]]),
                'reason' => 'Deal number format changed to APCN-YYYY-MM-NNN',
                'created_at' => $now,
            ]);
        }

        foreach ($counters as $period => $last) {
            DB::table('deal_number_sequences')->insert(['period' => $period, 'last_number' => $last]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_number_sequences');
    }
};
