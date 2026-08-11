<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->string('label')->nullable()->after('name');
            $table->text('description')->nullable()->after('label');
            $table->string('color', 20)->default('#6E0323')->after('description');
            $table->boolean('is_active')->default(true)->after('color');
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->string('module', 80)->nullable()->after('name');
            $table->string('label')->nullable()->after('module');
            $table->text('description')->nullable()->after('label');
            $table->unsignedInteger('sort_order')->default(0)->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['label', 'description', 'color', 'is_active']);
        });

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn(['module', 'label', 'description', 'sort_order']);
        });
    }
};
