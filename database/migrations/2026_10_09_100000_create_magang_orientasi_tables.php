<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magang_orientasi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('title');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location');
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('draft');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->foreignId('scheduled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['date', 'status']);
            $table->index('status');
        });

        // Keikutsertaan peserta; baris lama tidak dihapus saat dikeluarkan/dipindahkan (removed_at diisi).
        Schema::create('magang_orientasi_peserta', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('orientasi_id')
                ->constrained('magang_orientasi')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignUuid('peserta_id')
                ->constrained('magang_peserta')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('attendance_status', 30)->default('pending');
            $table->time('attended_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('attendance_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('attendance_recorded_at')->nullable();

            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('removed_at')->nullable();
            $table->string('removal_type', 30)->nullable();
            $table->text('removal_reason')->nullable();
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('rescheduled_from_id')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['orientasi_id', 'removed_at']);
            $table->index(['peserta_id', 'removed_at']);
            $table->index('attendance_status');
        });

        Schema::create('magang_orientasi_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('orientasi_id')
                ->constrained('magang_orientasi')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignUuid('peserta_id')
                ->nullable()
                ->constrained('magang_peserta')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('event', 40);
            $table->string('subject')->nullable();
            $table->text('notes')->nullable();
            $table->json('changes')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at', 6);
            $table->timestamps(6);
            $table->softDeletes(precision: 6);

            $table->index(['orientasi_id', 'occurred_at']);
            $table->index(['peserta_id', 'occurred_at']);
        });

        // Status orientasi peserta terpisah dari status pendaftaran (MagangPesertaStatus).
        Schema::table('magang_peserta', function (Blueprint $table) {
            $table->string('orientation_status', 30)->default('not_scheduled')->after('verified_at');
            $table->timestamp('orientation_completed_at')->nullable()->after('orientation_status');

            $table->index('orientation_status');
        });
    }

    public function down(): void
    {
        Schema::table('magang_peserta', function (Blueprint $table) {
            $table->dropIndex(['orientation_status']);
            $table->dropColumn(['orientation_status', 'orientation_completed_at']);
        });

        Schema::dropIfExists('magang_orientasi_histories');
        Schema::dropIfExists('magang_orientasi_peserta');
        Schema::dropIfExists('magang_orientasi');
    }
};
