<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('magang_peserta', function (Blueprint $table) {
            $table->string('data_status', 30)->default('pending')->after('status');
            $table->text('data_notes')->nullable()->after('data_status');
            $table->text('verification_notes')->nullable()->after('data_notes');
            $table->timestamp('submitted_at')->nullable()->after('verification_notes');
            $table->foreignId('verified_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');

            $table->index('submitted_at');
        });

        Schema::table('magang_dokumen_peserta', function (Blueprint $table) {
            $table->string('status', 30)->default('pending')->change();
            $table->text('verification_notes')->nullable()->after('status');
            $table->foreignId('verified_by')->nullable()->after('verification_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
        });

        DB::table('magang_peserta')->whereNull('submitted_at')->update(['submitted_at' => DB::raw('created_at')]);
        DB::table('magang_dokumen_peserta')->where('status', 'uploaded')->update(['status' => 'pending']);

        Schema::create('magang_verifikasi_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('peserta_id')
                ->constrained('magang_peserta')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignUuid('dokumen_id')
                ->nullable()
                ->constrained('magang_dokumen_peserta')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('event', 40);
            $table->string('subject')->nullable();
            $table->string('previous_status', 40)->nullable();
            $table->string('new_status', 40)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at', 6);
            $table->timestamps(6);
            $table->softDeletes(precision: 6);

            $table->index(['peserta_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('magang_verifikasi_histories');

        DB::table('magang_dokumen_peserta')->where('status', 'pending')->update(['status' => 'uploaded']);

        Schema::table('magang_dokumen_peserta', function (Blueprint $table) {
            $table->string('status', 30)->default('uploaded')->change();
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_notes', 'verified_at']);
        });

        Schema::table('magang_peserta', function (Blueprint $table) {
            $table->dropIndex(['submitted_at']);
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['data_status', 'data_notes', 'verification_notes', 'submitted_at', 'verified_at']);
        });
    }
};
