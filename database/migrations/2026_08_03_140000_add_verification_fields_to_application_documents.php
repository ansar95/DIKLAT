<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->timestamp('verification_started_at')->nullable()->after('sla_due_at');
            $table->timestamp('verification_completed_at')->nullable()->after('verification_started_at');
            $table->foreignId('verified_by')
                ->nullable()
                ->after('verification_completed_at')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('application_documents', function (Blueprint $table) {
            $table->string('verification_status', 50)->default('pending')->after('uploaded_by');
            $table->text('verification_notes')->nullable()->after('verification_status');
            $table->foreignId('verified_by')
                ->nullable()
                ->after('verification_notes')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');

            $table->index('verification_status');
        });
    }

    public function down(): void
    {
        Schema::table('application_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_status', 'verification_notes', 'verified_at']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_started_at', 'verification_completed_at']);
        });
    }
};
