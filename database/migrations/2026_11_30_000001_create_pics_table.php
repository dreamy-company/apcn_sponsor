<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone');
            $table->timestamps();
        });

        // Seed existing sponsor PICs so they appear in the PIC dropdown immediately.
        $now = now();
        $existing = DB::table('sponsors')
            ->select(['pic_name', 'pic_contact'])
            ->where('pic_name', '!=', '')
            ->distinct()
            ->get();

        foreach ($existing as $row) {
            DB::table('pics')->insert([
                'name' => $row->pic_name,
                'phone' => $row->pic_contact,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pics');
    }
};
