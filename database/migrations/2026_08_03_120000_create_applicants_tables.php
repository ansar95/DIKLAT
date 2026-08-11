<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('full_name');
            $table->string('birth_place');
            $table->date('birth_date');
            $table->string('gender', 20);
            $table->text('domicile_address');
            $table->text('identity_address');
            $table->foreignUuid('campus_id')->constrained('campuses')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('education_level_id')->constrained('education_levels')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('study_program_id')->constrained('study_programs')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('major_id')->constrained('majors')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('email')->unique();
            $table->string('phone', 30)->unique();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('internal_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('full_name');
            $table->index('gender');
            $table->index('is_active');
            $table->index('campus_id');
            $table->index('education_level_id');
            $table->index('study_program_id');
            $table->index('major_id');
            $table->index(['birth_date', 'is_active']);
        });

        Schema::create('applicant_activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('applicant_id')->constrained('applicants')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['applicant_id', 'occurred_at']);
            $table->index('type');
        });

        Schema::create('applicant_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('applicant_id')->constrained('applicants')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('name');
            $table->string('disk')->default('public');
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedInteger('size_kb')->default(0);
            $table->string('category', 50)->default('other');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['applicant_id', 'category']);
        });

        Schema::create('applicant_login_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('applicant_id')->constrained('applicants')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamp('logged_in_at');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('status', 30)->default('success');
            $table->timestamps();

            $table->index(['applicant_id', 'logged_in_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_login_histories');
        Schema::dropIfExists('applicant_documents');
        Schema::dropIfExists('applicant_activities');
        Schema::dropIfExists('applicants');
    }
};
