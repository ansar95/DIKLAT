<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->constrained('applications')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('decision', 50);
            $table->text('notes')->nullable();
            $table->foreignId('decided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('decided_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['application_id', 'decision']);
            $table->index('decided_at');
        });

        Schema::create('issued_letters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->constrained('applications')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignUuid('letter_template_id')
                ->nullable()
                ->constrained('letter_templates')
                ->nullOnDelete();
            $table->foreignUuid('signatory_id')
                ->nullable()
                ->constrained('signatories')
                ->nullOnDelete();
            $table->foreignUuid('approval_id')
                ->nullable()
                ->constrained('application_approvals')
                ->nullOnDelete();
            $table->string('letter_number')->unique();
            $table->uuid('verification_uuid')->unique();
            $table->longText('body_html');
            $table->string('pdf_path');
            $table->string('qr_path')->nullable();
            $table->string('status', 30)->default('valid');
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('emailed_at')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('application_id');
            $table->index('status');
            $table->index('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_letters');
        Schema::dropIfExists('application_approvals');
    }
};
