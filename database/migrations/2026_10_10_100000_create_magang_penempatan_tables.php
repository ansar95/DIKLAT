<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Masa magang peserta: seluruh periode penempatan harus berada di dalam rentang ini.
        Schema::table('magang_peserta', function (Blueprint $table) {
            $table->date('internship_start_date')->nullable()->after('orientation_completed_at');
            $table->date('internship_end_date')->nullable()->after('internship_start_date');
        });

        // Master Clinical Instructor; user_id disiapkan untuk akses CI pada modul berikutnya.
        Schema::create('clinical_instructors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('identity_number', 50)->nullable()->unique();
            $table->foreignUuid('hospital_unit_id')->nullable()->constrained('hospital_units')->cascadeOnUpdate()->nullOnDelete();
            $table->string('position')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'name']);
        });

        // Satu baris = satu periode penempatan satu peserta (1 ruangan + 1 CI).
        // Status yang disimpan hanya scheduled/cancelled; Aktif/Selesai dihitung dari tanggal.
        Schema::create('magang_penempatan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('peserta_id')->constrained('magang_peserta')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedSmallInteger('period_number');
            $table->date('start_date');
            $table->date('end_date');
            $table->foreignUuid('ruangan_id')->constrained('hospital_units')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('ci_id')->constrained('clinical_instructors')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 30)->default('scheduled');
            $table->text('notes')->nullable();
            $table->uuid('batch_id')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['peserta_id', 'status', 'start_date']);
            $table->index(['ci_id', 'start_date', 'end_date']);
            $table->index(['ruangan_id', 'start_date', 'end_date']);
            $table->index('batch_id');
        });

        Schema::create('magang_penempatan_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('penempatan_id')->nullable()->constrained('magang_penempatan')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignUuid('peserta_id')->constrained('magang_peserta')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('event', 40);
            $table->string('subject')->nullable();
            $table->text('notes')->nullable();
            $table->json('changes')->nullable();
            $table->uuid('batch_id')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at', 6);
            $table->timestamps(6);
            $table->softDeletes(precision: 6);

            $table->index(['peserta_id', 'occurred_at']);
            $table->index(['penempatan_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magang_penempatan_histories');
        Schema::dropIfExists('magang_penempatan');
        Schema::dropIfExists('clinical_instructors');

        Schema::table('magang_peserta', function (Blueprint $table) {
            $table->dropColumn(['internship_start_date', 'internship_end_date']);
        });
    }
};
