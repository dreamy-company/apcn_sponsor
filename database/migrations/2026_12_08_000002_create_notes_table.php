<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only notes on a deal or a sponsor: information, communication or
     * remarks, with who said it and through which channel. Notes are never
     * edited or deleted — a correction is a new note.
     */
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->morphs('notable');
            $table->string('section', 20)->default('general');
            $table->text('body');
            $table->string('source_person')->nullable();
            $table->string('channel', 20)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['notable_type', 'notable_id', 'section']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
