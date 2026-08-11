<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_submissions', 'verification_notes')) {
                $table->text('verification_notes')->nullable()->after('notes');
            }
        });

        Schema::table('payment_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_submissions', 'verified_by')) {
                $table->foreignId('verified_by')
                    ->nullable()
                    ->after('status')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('payment_submissions', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified_by');
            }

            if (! Schema::hasColumn('payment_submissions', 'current_version')) {
                $table->unsignedInteger('current_version')->default(1)->after('verified_at');
            }
        });

        if (! Schema::hasTable('payment_proof_versions')) {
            Schema::create('payment_proof_versions', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->foreignUuid('payment_submission_id')
                    ->constrained('payment_submissions')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->unsignedInteger('version_number');
                $table->date('transfer_date')->nullable();
                $table->string('sender_bank')->nullable();
                $table->string('sender_account_name')->nullable();
                $table->decimal('transfer_amount', 15, 2)->nullable();
                $table->text('notes')->nullable();
                $table->string('proof_path');
                $table->string('proof_original_name')->nullable();
                $table->string('proof_mime_type')->nullable();
                $table->unsignedInteger('proof_size')->nullable();
                $table->string('archived_reason', 100)->nullable();
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['payment_submission_id', 'version_number'], 'payment_proof_ver_unique');
                $table->index('uploaded_at', 'payment_proof_ver_uploaded_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_proof_versions');

        Schema::table('payment_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('payment_submissions', 'verified_by')) {
                $table->dropConstrainedForeignId('verified_by');
            }

            foreach (['verification_notes', 'verified_at', 'current_version'] as $column) {
                if (Schema::hasColumn('payment_submissions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

};
