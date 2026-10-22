<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            // How the placement is shared: sole, co, shared, rotating.
            // NULL = not specified in the prospectus.
            $table->string('sharing', 20)->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn('sharing');
        });
    }
};
