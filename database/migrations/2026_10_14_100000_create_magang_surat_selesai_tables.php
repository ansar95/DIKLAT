<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magang_surat_selesai', function (Blueprint $table) {
            $table->uuid('id')->primary();
            // UUID publik untuk QR/verifikasi; ID baris tidak pernah ditampilkan ke publik.
            $table->uuid('uuid')->unique();
            $table->foreignUuid('magang_peserta_id')->constrained('magang_peserta')->cascadeOnDelete();
            // Terisi peserta_id selama surat belum dibatalkan: menjamin satu surat aktif per peserta.
            $table->uuid('active_key')->nullable()->unique();
            $table->unsignedInteger('version')->default(1);
            $table->uuid('replaces_id')->nullable()->index();
            $table->uuid('replaced_by_id')->nullable()->index();
            $table->text('reissue_reason')->nullable();
            $table->string('jenis_surat', 60);
            $table->string('nomor_surat', 100)->nullable()->unique();
            $table->date('tanggal_surat')->nullable();
            $table->foreignUuid('template_id')->nullable()->constrained('letter_templates')->nullOnDelete();
            $table->string('template_name', 255)->nullable();
            $table->string('template_version', 20)->nullable();
            $table->foreignUuid('penandatangan_id')->nullable()->constrained('signatories')->nullOnDelete();
            $table->json('penandatangan_snapshot')->nullable();
            $table->json('data_snapshot')->nullable();
            $table->longText('body_html')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->unsignedInteger('total_durasi_hari')->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('predikat', 100)->nullable();
            $table->string('status', 20);
            $table->string('file_path', 255)->nullable();
            $table->string('qr_path', 255)->nullable();
            $table->string('verification_url', 255)->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('emailed_at')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->unsignedInteger('verification_count')->default(0);
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['magang_peserta_id', 'status']);
            $table->index('status');
            $table->index('tanggal_surat');
        });

        Schema::create('magang_surat_selesai_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('surat_id')->nullable()->constrained('magang_surat_selesai')->nullOnDelete();
            $table->foreignUuid('peserta_id')->nullable()->constrained('magang_peserta')->nullOnDelete();
            $table->string('event', 40);
            $table->string('subject', 255)->nullable();
            $table->text('notes')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at', 6);
            $table->timestamps(6);
            $table->softDeletes(precision: 6);

            $table->index(['peserta_id', 'occurred_at']);
            $table->index(['surat_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magang_surat_selesai_histories');
        Schema::dropIfExists('magang_surat_selesai');
    }
};
