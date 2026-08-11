<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('application_id')
                ->unique()
                ->constrained('applications')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('invoice_number')->unique();
            $table->foreignUuid('tariff_id')
                ->nullable()
                ->constrained('tariffs')
                ->nullOnDelete();
            $table->foreignUuid('bank_account_id')
                ->constrained('bank_accounts')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->decimal('base_amount', 15, 2);
            $table->decimal('final_base_amount', 15, 2);
            $table->boolean('amount_adjusted')->default(false);
            $table->text('adjustment_reason')->nullable();
            $table->json('additional_fees')->nullable();
            $table->decimal('additional_total', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2);
            $table->text('payment_notes')->nullable();
            $table->string('status', 50)->default('unpaid');
            $table->timestamp('issued_at');
            $table->timestamp('due_at');
            $table->foreignId('issued_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('issued_at');
            $table->index('due_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
