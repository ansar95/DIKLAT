<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sla_days')->default(7);
            $table->boolean('is_active')->default(true);
            $table->string('icon')->nullable();
            $table->string('badge_color')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('is_active');
            $table->index('sort_order');
        });

        Schema::create('service_requirements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('name');
            $table->string('code');
            $table->boolean('is_required')->default(true);
            $table->string('allowed_mimes');
            $table->unsignedInteger('max_size_kb')->default(5120);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['service_id', 'code']);
            $table->index('service_id');
            $table->index('is_active');
        });

        Schema::create('campuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('abbreviation')->nullable();
            $table->string('city')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('city');
            $table->index('is_active');
        });

        Schema::create('education_levels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('is_active');
        });

        Schema::create('study_programs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campus_id')
                ->constrained('campuses')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['campus_id', 'name']);
            $table->index('campus_id');
            $table->index('name');
        });

        Schema::create('majors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('study_program_id')
                ->constrained('study_programs')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('study_program_id');
            $table->index('name');
        });

        Schema::create('hospital_units', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('is_active');
        });

        Schema::create('research_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('is_active');
        });

        Schema::create('tariffs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('effective_date');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('service_id');
            $table->index('effective_date');
            $table->index('is_active');
        });

        Schema::create('tariff_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tariff_id')
                ->constrained('tariffs')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignUuid('service_id')
                ->constrained('services')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->decimal('previous_amount', 15, 2)->nullable();
            $table->decimal('new_amount', 15, 2);
            $table->date('previous_effective_date')->nullable();
            $table->date('new_effective_date')->nullable();
            $table->timestamp('changed_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tariff_id');
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('bank_name');
            $table->string('account_number');
            $table->string('account_holder');
            $table->string('branch')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('is_active');
            $table->index('is_default');
        });

        Schema::create('signatories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('nip')->nullable();
            $table->string('position');
            $table->string('signature_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('is_active');
        });

        Schema::create('letter_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('service_id')
                ->nullable()
                ->constrained('services')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('name');
            $table->longText('body');
            $table->string('version')->default('1.0');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('service_id');
            $table->index('name');
            $table->index('is_active');
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('subject');
            $table->longText('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('letter_templates');
        Schema::dropIfExists('signatories');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('tariff_histories');
        Schema::dropIfExists('tariffs');
        Schema::dropIfExists('research_types');
        Schema::dropIfExists('hospital_units');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('study_programs');
        Schema::dropIfExists('education_levels');
        Schema::dropIfExists('campuses');
        Schema::dropIfExists('service_requirements');
        Schema::dropIfExists('services');
    }
};
