<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master predikat; rentang nilai opsional dan dapat dikonfigurasi DIKLAT (tidak dikunci di source code).
        Schema::create('magang_predikat', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 10);
            $table->string('name', 100);
            $table->decimal('min_score', 5, 2)->nullable();
            $table->decimal('max_score', 5, 2)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('code');
            $table->index(['is_active', 'sort_order']);
        });

        // Satu penilaian akhir per peserta. Data monitoring tetap dibaca dari penempatan → lembar → entry;
        // summary_snapshot hanya ringkasan per periode yang dibekukan saat finalisasi.
        Schema::create('magang_penilaian_akhir', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('peserta_id')->unique()->constrained('magang_peserta')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 30)->default('in_progress');
            $table->string('method', 30);
            $table->decimal('final_score', 5, 2)->nullable();
            $table->foreignUuid('predikat_id')->nullable()->constrained('magang_predikat')->cascadeOnUpdate()->nullOnDelete();
            $table->string('predikat_code', 10)->nullable();
            $table->string('predikat_name', 100)->nullable();
            $table->text('final_notes')->nullable();
            $table->text('follow_up_summary')->nullable();
            $table->json('summary_snapshot')->nullable();
            $table->unsignedInteger('revision_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });

        Schema::create('magang_penilaian_akhir_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('penilaian_id')->constrained('magang_penilaian_akhir')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('peserta_id')->constrained('magang_peserta')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('event', 40);
            $table->string('subject')->nullable();
            $table->text('notes')->nullable();
            $table->json('changes')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at', 6);
            $table->timestamps(6);
            $table->softDeletes('deleted_at', 6);

            $table->index(['penilaian_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magang_penilaian_akhir_histories');
        Schema::dropIfExists('magang_penilaian_akhir');
        Schema::dropIfExists('magang_predikat');
    }
};
