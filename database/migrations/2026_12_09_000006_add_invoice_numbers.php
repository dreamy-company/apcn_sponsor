<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One invoice per payment term: INV-<deal number>-NN. The number is given
     * once (first download) and never reused — deals.last_invoice_number only
     * grows, even when a term is later removed.
     */
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->unsignedInteger('last_invoice_number')->default(0)->after('status');
        });

        Schema::table('payment_terms', function (Blueprint $table) {
            $table->string('invoice_number')->nullable()->unique()->after('status');
            $table->date('invoice_issued_at')->nullable()->after('invoice_number');
        });
    }

    public function down(): void
    {
        Schema::table('payment_terms', function (Blueprint $table) {
            $table->dropUnique(['invoice_number']);
            $table->dropColumn(['invoice_number', 'invoice_issued_at']);
        });

        Schema::table('deals', function (Blueprint $table) {
            $table->dropColumn('last_invoice_number');
        });
    }
};
