<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_sequences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('service_code', 50);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_sequence')->default(0);
            $table->timestamps();

            $table->unique(['service_code', 'year']);
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('registration_number')->nullable()->unique();
            $table->foreignUuid('applicant_id')
                ->constrained('applicants')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignUuid('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('type', 50);
            $table->string('status', 50)->default('draft');
            $table->string('title', 500);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->json('form_data')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('sla_due_at')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('applicant_id');
            $table->index('service_id');
            $table->index('type');
            $table->index('status');
            $table->index('submitted_at');
            $table->index(['status', 'type']);
            $table->index('title');
        });

        Schema::create('application_hospital_unit', function (Blueprint $table) {
            $table->foreignUuid('application_id')
                ->constrained('applications')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignUuid('hospital_unit_id')
                ->constrained('hospital_units')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->timestamps();

            $table->primary(['application_id', 'hospital_unit_id']);
        });

        Schema::create('application_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->constrained('applications')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('name');
            $table->string('nim')->nullable();
            $table->foreignUuid('study_program_id')
                ->nullable()
                ->constrained('study_programs')
                ->nullOnDelete();
            $table->foreignUuid('major_id')
                ->nullable()
                ->constrained('majors')
                ->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_leader')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('application_id');
        });

        Schema::create('application_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->constrained('applications')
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
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['application_id', 'service_requirement_id'], 'app_requirement_unique');
            $table->index('application_id');
        });

        Schema::create('application_activities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->constrained('applications')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['application_id', 'occurred_at']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_activities');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('application_members');
        Schema::dropIfExists('application_hospital_unit');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('registration_sequences');
    }
};
