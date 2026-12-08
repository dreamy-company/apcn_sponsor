<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Company details kept by J4U for tracing: legal data, several emails and
     * contact persons, and supporting documents (Letter of Agreement, …).
     * Admin-only — the company never edits this. Everything belongs to the sponsor.
     */
    public function up(): void
    {
        Schema::table('sponsors', function (Blueprint $table) {
            $table->string('legal_name')->nullable()->after('drive_url');
            $table->text('address')->nullable()->after('legal_name');
            $table->string('npwp', 50)->nullable()->after('address');
            $table->text('billing_address')->nullable()->after('npwp');
            $table->text('company_notes')->nullable()->after('billing_address');
        });

        Schema::create('sponsor_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('label', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('sponsor_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('position')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('sponsor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained()->restrictOnDelete();
            $table->string('type', 40);
            $table->string('name')->nullable();
            $table->string('disk', 20);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_documents');
        Schema::dropIfExists('sponsor_contacts');
        Schema::dropIfExists('sponsor_emails');

        Schema::table('sponsors', function (Blueprint $table) {
            $table->dropColumn(['legal_name', 'address', 'npwp', 'billing_address', 'company_notes']);
        });
    }
};
