<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notice SMS dispatch tracking: a published notice with send_sms queues
 * SMS once; sms_dispatched_at stops re-sends on every edit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notices')) {
            return;
        }
        Schema::table('notices', function (Blueprint $table) {
            if (! Schema::hasColumn('notices', 'sms_dispatched_at')) {
                $table->timestamp('sms_dispatched_at')->nullable();
            }
            if (! Schema::hasColumn('notices', 'sms_queued_count')) {
                $table->unsignedInteger('sms_queued_count')->default(0);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('notices')) {
            return;
        }
        Schema::table('notices', function (Blueprint $table) {
            foreach (['sms_dispatched_at', 'sms_queued_count'] as $column) {
                if (Schema::hasColumn('notices', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
