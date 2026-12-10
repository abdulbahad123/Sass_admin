<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agencies')) {
            Schema::table('agencies', function (Blueprint $table) {
                if (!Schema::hasColumn('agencies', 'billing_hold')) {
                    $table->boolean('billing_hold')->default(false)->after('status');
                }
                if (!Schema::hasColumn('agencies', 'billing_hold_until')) {
                    $table->timestamp('billing_hold_until')->nullable()->after('billing_hold');
                }
                if (!Schema::hasColumn('agencies', 'billing_hold_reason')) {
                    $table->string('billing_hold_reason')->nullable()->after('billing_hold_until');
                }
                if (!Schema::hasColumn('agencies', 'suspended_reason')) {
                    $table->string('suspended_reason')->nullable()->after('billing_hold_reason');
                }
                if (!Schema::hasColumn('agencies', 'auto_suspended_at')) {
                    $table->timestamp('auto_suspended_at')->nullable()->after('suspended_reason');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('agencies')) {
            Schema::table('agencies', function (Blueprint $table) {
                $cols = ['billing_hold', 'billing_hold_until', 'billing_hold_reason', 'suspended_reason', 'auto_suspended_at'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('agencies', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
