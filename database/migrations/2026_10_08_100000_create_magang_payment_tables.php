<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tarif kategori Magang tidak terikat layanan Penelitian/Pengambilan Data.
        Schema::table('tariffs', function (Blueprint $table) {
            $table->uuid('service_id')->nullable()->change();
            $table->string('category', 30)->default('application')->after('service_id');
            $table->string('code', 50)->nullable()->after('category');
            $table->string('name')->nullable()->after('code');
            $table->foreignUuid('bank_account_id')
                ->nullable()
                ->after('amount')
                ->constrained('bank_accounts')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->date('end_date')->nullable()->after('effective_date');

            $table->index('category');
            $table->index('code');
        });

        Schema::table('tariff_histories', function (Blueprint $table) {
            $table->uuid('service_id')->nullable()->change();
        });

        Schema::table('magang_surat_masuk', function (Blueprint $table) {
            $table->foreignId('portal_user_id')->nullable()->after('notes')->constrained('users')->nullOnDelete();
        });

        Schema::create('magang_tagihan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('peserta_id')
                ->constrained('magang_peserta')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('invoice_number', 50)->unique();

            // Snapshot tarif & rekening saat penetapan; tidak dihitung ulang dari master.
            $table->foreignUuid('tariff_id')->nullable()->constrained('tariffs')->cascadeOnUpdate()->nullOnDelete();
            $table->string('tariff_code', 50)->nullable();
            $table->string('tariff_name');
            $table->decimal('master_amount', 15, 2);
            $table->decimal('amount', 15, 2);
            $table->boolean('amount_overridden')->default(false);
            $table->text('override_reason')->nullable();
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('overridden_at')->nullable();

            $table->foreignUuid('bank_account_id')->nullable()->constrained('bank_accounts')->cascadeOnUpdate()->nullOnDelete();
            $table->string('bank_name')->nullable();
            $table->string('account_number', 100)->nullable();
            $table->string('account_holder')->nullable();

            $table->string('status', 30)->default('unpaid');
            $table->text('notes')->nullable();
            $table->timestamp('issued_at');
            $table->date('due_date')->nullable();
            $table->foreignId('determined_by')->nullable()->constrained('users')->nullOnDelete();

            $table->decimal('paid_amount', 15, 2)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();

            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['peserta_id', 'status']);
            $table->index('status');
            $table->index('issued_at');
        });

        Schema::create('magang_pembayaran', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tagihan_id')
                ->constrained('magang_tagihan')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->date('transfer_date');
            $table->string('sender_bank', 100);
            $table->string('sender_name');
            $table->decimal('transfer_amount', 15, 2);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('verification_notes')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tagihan_id', 'version']);
            $table->index('status');
            $table->index('transfer_date');
        });

        Schema::table('magang_verifikasi_histories', function (Blueprint $table) {
            $table->foreignUuid('tagihan_id')
                ->nullable()
                ->after('dokumen_id')
                ->constrained('magang_tagihan')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('magang_verifikasi_histories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tagihan_id');
        });

        Schema::dropIfExists('magang_pembayaran');
        Schema::dropIfExists('magang_tagihan');

        Schema::table('magang_surat_masuk', function (Blueprint $table) {
            $table->dropConstrainedForeignId('portal_user_id');
        });

        Schema::table('tariffs', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropIndex(['code']);
            $table->dropConstrainedForeignId('bank_account_id');
            $table->dropColumn(['category', 'code', 'name', 'end_date']);
        });

        // service_id dikembalikan wajib hanya jika tidak ada tarif tanpa layanan.
        if (! DB::table('tariffs')->whereNull('service_id')->exists()) {
            Schema::table('tariffs', function (Blueprint $table) {
                $table->uuid('service_id')->nullable(false)->change();
            });
        }

        if (! DB::table('tariff_histories')->whereNull('service_id')->exists()) {
            Schema::table('tariff_histories', function (Blueprint $table) {
                $table->uuid('service_id')->nullable(false)->change();
            });
        }
    }
};
