<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles')) {
            try {
                Schema::table('roles', function (Blueprint $table) {
                    $table->dropUnique('roles_name_unique');
                });
            } catch (\Throwable $e) {
                // Index may already be dropped or named differently
            }
        }
    }

    public function down(): void
    {
        // Intentionally left non-destructive for multi-agency role names
    }
};
