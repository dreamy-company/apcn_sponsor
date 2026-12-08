<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Changing activity_logs.deal_id rebuilds the table on SQLite, which
     * ignores `PRAGMA foreign_keys` inside a transaction — run outside one so
     * nothing can cascade (see restrict_destructive_foreign_keys).
     *
     * @var bool
     */
    public $withinTransaction = false;

    /**
     * Every ledger entry records why the change was made and who it came from
     * (reason + source person + channel). Entries can also belong to a sponsor
     * rather than a deal, so deal_id becomes nullable and sponsor_id is added.
     */
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->foreignId('deal_id')->nullable()->change();
            $table->foreignId('sponsor_id')->nullable()->after('deal_id')->constrained()->restrictOnDelete();
            $table->text('reason')->nullable()->after('details');
            $table->string('source_person')->nullable()->after('reason');
            $table->string('channel', 20)->nullable()->after('source_person');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sponsor_id');
            $table->dropColumn(['reason', 'source_person', 'channel']);
        });
    }
};
