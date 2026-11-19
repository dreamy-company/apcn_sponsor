<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * On SQLite, changing a foreign key rebuilds the table (create temp →
     * copy → drop → rename). Laravel disables FK enforcement for that, but
     * SQLite ignores `PRAGMA foreign_keys` inside a transaction — and dropping
     * `deals` with enforcement on would cascade-delete its items, terms and
     * logs. Running outside a transaction makes the PRAGMA effective. MySQL
     * alters foreign keys natively and is unaffected.
     *
     * @var bool
     */
    public $withinTransaction = false;

    /**
     * Deleting a doctor, sponsor, item or deal must never silently cascade
     * into deals, deal lines, material checklists or the audit ledger (BR-06).
     * The app already refuses these deletes; the database now does too.
     *
     * Kept as cascade on purpose: deal_items.deal_id, payment_terms.deal_id,
     * material_deadlines.deal_id, deal_assets.deal_id (owned by the deal) and
     * package_item.* (catalog composition).
     *
     * @var list<array{table: string, column: string, references: string}>
     */
    private array $keys = [
        ['table' => 'deals', 'column' => 'doctor_id', 'references' => 'users'],
        ['table' => 'deals', 'column' => 'sponsor_id', 'references' => 'sponsors'],
        ['table' => 'activity_logs', 'column' => 'deal_id', 'references' => 'deals'],
        ['table' => 'deal_items', 'column' => 'item_id', 'references' => 'items'],
        ['table' => 'material_deadlines', 'column' => 'item_id', 'references' => 'items'],
    ];

    public function up(): void
    {
        foreach ($this->keys as $key) {
            Schema::table($key['table'], function (Blueprint $table) use ($key): void {
                $table->dropForeign([$key['column']]);
                $table->foreign($key['column'])->references('id')->on($key['references'])->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->keys as $key) {
            Schema::table($key['table'], function (Blueprint $table) use ($key): void {
                $table->dropForeign([$key['column']]);
                $table->foreign($key['column'])->references('id')->on($key['references'])->cascadeOnDelete();
            });
        }
    }
};
