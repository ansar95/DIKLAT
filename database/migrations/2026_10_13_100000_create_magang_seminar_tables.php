<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magang_seminar_pengajuan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('peserta_id')->constrained('magang_peserta')->cascadeOnDelete();
            $table->boolean('is_current')->default(true);
            $table->string('option', 10);
            $table->string('status', 30);
            $table->string('title', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('chosen_at')->nullable();
            $table->foreignId('chosen_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('revision_count')->default(0);
            $table->text('revision_notes')->nullable();
            $table->timestamp('revision_requested_at')->nullable();
            $table->foreignId('revision_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            // Disiapkan untuk nilai seminar bila kelak dibutuhkan DIKLAT; belum ditampilkan.
            $table->decimal('score', 5, 2)->nullable();
            $table->string('predicate', 50)->nullable();
            $table->text('score_notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['peserta_id', 'is_current']);
            $table->index(['status', 'is_current']);
        });

        Schema::create('magang_seminar_jadwal', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 40)->unique();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location', 255);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft');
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
        });

        Schema::create('magang_seminar_jadwal_peserta', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('jadwal_id')->constrained('magang_seminar_jadwal')->cascadeOnDelete();
            $table->foreignUuid('peserta_id')->constrained('magang_peserta')->cascadeOnDelete();
            $table->foreignUuid('pengajuan_id')->constrained('magang_seminar_pengajuan')->cascadeOnDelete();
            $table->string('attendance_status', 20)->default('pending');
            $table->time('attended_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('attendance_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('attendance_recorded_at')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('removed_at')->nullable();
            $table->string('removal_type', 20)->nullable();
            $table->text('removal_reason')->nullable();
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('rescheduled_from_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['jadwal_id', 'removed_at']);
            $table->index(['peserta_id', 'removed_at']);
        });

        Schema::create('magang_seminar_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('peserta_id')->nullable()->constrained('magang_peserta')->nullOnDelete();
            $table->foreignUuid('pengajuan_id')->nullable()->constrained('magang_seminar_pengajuan')->nullOnDelete();
            $table->foreignUuid('jadwal_id')->nullable()->constrained('magang_seminar_jadwal')->nullOnDelete();
            $table->string('event', 40);
            $table->string('subject', 255)->nullable();
            $table->text('notes')->nullable();
            $table->json('changes')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at', 6);
            $table->timestamps(6);
            $table->softDeletes(precision: 6);

            $table->index(['peserta_id', 'occurred_at']);
            $table->index(['jadwal_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magang_seminar_histories');
        Schema::dropIfExists('magang_seminar_jadwal_peserta');
        Schema::dropIfExists('magang_seminar_jadwal');
        Schema::dropIfExists('magang_seminar_pengajuan');
    }
};
