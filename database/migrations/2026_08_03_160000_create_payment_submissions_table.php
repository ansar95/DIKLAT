<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('invoice_id')
                ->constrained('invoices')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignUuid('application_id')
                ->constrained('applications')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignUuid('applicant_id')
                ->constrained('applicants')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('transfer_date');
            $table->string('sender_bank');
            $table->string('sender_account_name');
            $table->decimal('transfer_amount', 15, 2);
            $table->text('notes')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_original_name')->nullable();
            $table->string('proof_mime_type')->nullable();
            $table->unsignedInteger('proof_size')->nullable();
            $table->string('status', 50)->default('awaiting_verification');
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->softDeletes();

            $table->unique('invoice_id');
            $table->index('applicant_id');
            $table->index('application_id');
            $table->index('status');
            $table->index('submitted_at');
            $table->index('transfer_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_submissions');
    }
};
