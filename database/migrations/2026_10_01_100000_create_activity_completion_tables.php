<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requirements', function (Blueprint $table) {
            $table->string('category', 30)->default('application')->after('service_id');
            $table->index(['service_id', 'category']);
        });

        Schema::table('letter_templates', function (Blueprint $table) {
            $table->string('letter_type', 30)->default('permit')->after('service_id');
            $table->index('letter_type');
        });

        Schema::create('activity_completions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->unique()
                ->constrained('applications')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('status', 40)->default('draft');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('title', 500)->nullable();
            $table->text('data_types')->nullable();
            $table->text('implementation_notes')->nullable();
            $table->boolean('statement_agreed')->default(false);
            $table->timestamp('statement_agreed_at')->nullable();
            $table->boolean('data_revision_required')->default(false);
            $table->text('revision_notes')->nullable();
            $table->text('decision_notes')->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->timestamp('first_submitted_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('submitted_at');
        });

        Schema::create('activity_completion_hospital_unit', function (Blueprint $table) {
            $table->foreignUuid('activity_completion_id')
                ->constrained('activity_completions')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignUuid('hospital_unit_id')
                ->constrained('hospital_units')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->timestamps();

            $table->primary(['activity_completion_id', 'hospital_unit_id'], 'completion_unit_primary');
        });

        Schema::create('activity_completion_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('activity_completion_id')
                ->constrained('activity_completions')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignUuid('service_requirement_id')
                ->constrained('service_requirements')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->text('verification_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['activity_completion_id', 'service_requirement_id', 'is_current'], 'completion_doc_current_idx');
        });

        Schema::create('activity_completion_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('activity_completion_id')
                ->constrained('activity_completions')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(['activity_completion_id', 'version'], 'completion_version_unique');
        });

        Schema::table('issued_letters', function (Blueprint $table) {
            $table->string('letter_type', 30)->default('permit')->after('application_id');
            $table->foreignUuid('activity_completion_id')
                ->nullable()
                ->after('approval_id')
                ->constrained('activity_completions')
                ->nullOnDelete();
            $table->index(['application_id', 'letter_type']);
        });

        // Permohonan yang surat izinnya sudah terbit masuk ke tahap konfirmasi penyelesaian.
        DB::table('applications')
            ->where('status', 'completed')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('issued_letters')
                    ->whereColumn('issued_letters.application_id', 'applications.id')
                    ->where('issued_letters.letter_type', 'permit')
                    ->whereNull('issued_letters.deleted_at');
            })
            ->update(['status' => 'awaiting_completion_confirmation']);
    }

    public function down(): void
    {
        DB::table('applications')
            ->whereIn('status', [
                'awaiting_completion_confirmation',
                'awaiting_completion_verification',
                'completion_revision_required',
                'completion_rejected',
            ])
            ->update(['status' => 'completed']);

        DB::table('issued_letters')->where('letter_type', 'completion')->delete();

        Schema::table('issued_letters', function (Blueprint $table) {
            $table->dropIndex(['application_id', 'letter_type']);
            $table->dropConstrainedForeignId('activity_completion_id');
            $table->dropColumn('letter_type');
        });

        Schema::dropIfExists('activity_completion_versions');
        Schema::dropIfExists('activity_completion_documents');
        Schema::dropIfExists('activity_completion_hospital_unit');
        Schema::dropIfExists('activity_completions');

        Schema::table('letter_templates', function (Blueprint $table) {
            $table->dropIndex(['letter_type']);
            $table->dropColumn('letter_type');
        });

        Schema::table('service_requirements', function (Blueprint $table) {
            $table->dropIndex(['service_id', 'category']);
            $table->dropColumn('category');
        });
    }
};
