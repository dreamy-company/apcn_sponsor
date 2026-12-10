<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Doctors on a deal besides its lead initiator (deals.doctor_id).
     */
    public function up(): void
    {
        Schema::create('deal_co_doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['deal_id', 'doctor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deal_co_doctors');
    }
};
