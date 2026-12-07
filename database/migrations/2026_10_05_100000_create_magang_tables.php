<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Persyaratan kategori Magang berlaku umum, tidak terikat layanan.
        Schema::table('service_requirements', function (Blueprint $table) {
            $table->uuid('service_id')->nullable()->change();
        });

        Schema::create('magang_surat_masuk', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('letter_number', 150);
            $table->date('letter_date');
            $table->date('received_date');
            $table->foreignUuid('campus_id')
                ->constrained('campuses')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('subject');
            $table->string('file_path');
            $table->string('file_original_name');
            $table->string('file_mime_type')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->string('status', 40)->default('awaiting_verification');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('received_date');
            $table->index('letter_number');
        });

        Schema::create('magang_peserta', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('surat_masuk_id')
                ->constrained('magang_surat_masuk')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('registration_number', 50)->unique();
            $table->string('full_name');
            $table->string('nim', 50)->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 10);
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->foreignUuid('education_level_id')
                ->constrained('education_levels')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignUuid('study_program_id')
                ->constrained('study_programs')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignUuid('major_id')
                ->nullable()
                ->constrained('majors')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('status', 40)->default('awaiting_verification');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('full_name');
        });

        Schema::create('magang_dokumen_peserta', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('peserta_id')
                ->constrained('magang_peserta')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignUuid('service_requirement_id')
                ->constrained('service_requirements')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->string('status', 30)->default('uploaded');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['peserta_id', 'service_requirement_id', 'is_current'], 'magang_doc_current_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magang_dokumen_peserta');
        Schema::dropIfExists('magang_peserta');
        Schema::dropIfExists('magang_surat_masuk');

        // service_id dikembalikan wajib hanya jika tidak ada persyaratan Magang tanpa layanan.
        if (! DB::table('service_requirements')->whereNull('service_id')->exists()) {
            Schema::table('service_requirements', function (Blueprint $table) {
                $table->uuid('service_id')->nullable(false)->change();
            });
        }
    }
};
