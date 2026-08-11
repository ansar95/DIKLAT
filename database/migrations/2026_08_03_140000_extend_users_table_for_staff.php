<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('avatar_path')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('avatar_path');
            $table->string('work_unit')->nullable()->after('is_active');
            $table->string('position')->nullable()->after('work_unit');
            $table->boolean('email_notifications')->default(true)->after('position');
            $table->timestamp('activated_at')->nullable()->after('email_verified_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'phone',
                'avatar_path',
                'is_active',
                'work_unit',
                'position',
                'email_notifications',
                'activated_at',
                'deleted_at',
            ]);
        });
    }
};
