<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master aspek pemantauan yang dapat dikonfigurasi DIKLAT tanpa mengubah struktur database.
        Schema::create('magang_aspek_pemantauan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50);
            $table->string('name');
            $table->string('assessment_type', 20)->default('yes_no');
            $table->json('options')->nullable();
            $table->decimal('min_score', 8, 2)->nullable();
            $table->decimal('max_score', 8, 2)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('code');
            $table->index(['is_active', 'sort_order']);
        });

        // Satu lembar per periode penempatan. Peserta, ruangan, CI, dan tanggal dibaca dari penempatan;
        // aspek yang berlaku disimpan sebagai snapshot saat lembar dibuat.
        Schema::create('magang_lembar_pemantauan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('penempatan_id')->unique()->constrained('magang_penempatan')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('peserta_id')->constrained('magang_peserta')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 30)->default('not_assessed');
            $table->json('aspects');
            $table->text('general_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['peserta_id', 'status']);
            $table->index('status');
        });

        // Satu entry = satu kali monitoring pada tanggal tertentu dalam periode. CI disalin dari penempatan.
        Schema::create('magang_pemantauan_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('lembar_id')->constrained('magang_lembar_pemantauan')->cascadeOnUpdate()->restrictOnDelete();
            $table->date('monitoring_date');
            $table->foreignUuid('ci_id')->constrained('clinical_instructors')->cascadeOnUpdate()->restrictOnDelete();
            $table->text('result_notes')->nullable();
            $table->text('follow_up')->nullable();
            $table->boolean('needs_follow_up')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['lembar_id', 'monitoring_date']);
        });

        // Nilai per aspek dengan snapshot kode/nama/tipe sehingga histori tidak mengikuti perubahan master.
        Schema::create('magang_pemantauan_nilai', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('entry_id')->constrained('magang_pemantauan_entries')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignUuid('aspek_id')->nullable()->constrained('magang_aspek_pemantauan')->cascadeOnUpdate()->nullOnDelete();
            $table->string('aspect_code', 50);
            $table->string('aspect_name');
            $table->string('assessment_type', 20);
            $table->text('value')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['entry_id', 'aspect_code']);
        });

        Schema::create('magang_pemantauan_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('lembar_id')->constrained('magang_lembar_pemantauan')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('entry_id')->nullable()->constrained('magang_pemantauan_entries')->cascadeOnUpdate()->nullOnDelete();
            $table->string('event', 40);
            $table->string('subject')->nullable();
            $table->text('notes')->nullable();
            $table->json('changes')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at', 6);
            $table->timestamps(6);
            $table->softDeletes('deleted_at', 6);

            $table->index(['lembar_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magang_pemantauan_histories');
        Schema::dropIfExists('magang_pemantauan_nilai');
        Schema::dropIfExists('magang_pemantauan_entries');
        Schema::dropIfExists('magang_lembar_pemantauan');
        Schema::dropIfExists('magang_aspek_pemantauan');
    }
};
