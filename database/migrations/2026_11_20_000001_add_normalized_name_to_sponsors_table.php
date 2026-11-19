<?php

use App\Models\Sponsor;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sponsors are matched by a normalized company name (case, punctuation and
     * extra spaces ignored), enforced by a unique index.
     *
     * Existing sponsors that normalize to the same name are the same company:
     * their deals are moved to the oldest sponsor (logged on each deal as
     * "sponsor.merged"), and the now-empty duplicate rows are removed — the
     * same orphan cleanup the app already does when a deal changes sponsor.
     * No deal, item, payment or log is deleted.
     */
    public function up(): void
    {
        Schema::table('sponsors', function (Blueprint $table): void {
            $table->string('normalized_name')->nullable()->after('company_name');
        });

        $sponsors = DB::table('sponsors')->orderBy('id')->get(['id', 'company_name', 'pic_name', 'pic_contact']);

        foreach ($sponsors as $sponsor) {
            DB::table('sponsors')->where('id', $sponsor->id)->update([
                'normalized_name' => Sponsor::normalizeName((string) $sponsor->company_name),
            ]);
        }

        DB::transaction(function () use ($sponsors): void {
            $sponsors
                ->groupBy(fn ($s): string => Sponsor::normalizeName((string) $s->company_name))
                ->filter(fn ($group): bool => $group->count() > 1)
                ->each(function ($group): void {
                    $canonical = $group->first(); // lowest id: ordered above

                    foreach ($group->slice(1) as $duplicate) {
                        $dealIds = DB::table('deals')->where('sponsor_id', $duplicate->id)->pluck('id');

                        foreach ($dealIds as $dealId) {
                            DB::table('activity_logs')->insert([
                                'deal_id' => $dealId,
                                'user_id' => null,
                                'action' => 'sponsor.merged',
                                'details' => json_encode([
                                    'company_name' => ['old' => $duplicate->company_name, 'new' => $canonical->company_name],
                                    'pic_name' => ['old' => $duplicate->pic_name, 'new' => $canonical->pic_name],
                                    'pic_contact' => ['old' => $duplicate->pic_contact, 'new' => $canonical->pic_contact],
                                ]),
                                'created_at' => now(),
                            ]);
                        }

                        DB::table('deals')->where('sponsor_id', $duplicate->id)->update(['sponsor_id' => $canonical->id]);
                        DB::table('sponsors')->where('id', $duplicate->id)->delete();
                    }
                });
        });

        // Left nullable on purpose: making it NOT NULL needs ->change(), which
        // rebuilds the table on SQLite. The Sponsor model always fills it.
        Schema::table('sponsors', function (Blueprint $table): void {
            $table->unique('normalized_name');
        });
    }

    public function down(): void
    {
        Schema::table('sponsors', function (Blueprint $table): void {
            $table->dropUnique(['normalized_name']);
            $table->dropColumn('normalized_name');
        });
    }
};
