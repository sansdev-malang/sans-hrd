<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_requests', 'sync_group_key')) {
                $table->string('sync_group_key', 64)->nullable()->index()->after('remote_leave_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            if (Schema::hasColumn('leave_requests', 'sync_group_key')) {
                $table->dropIndex(['sync_group_key']);
                $table->dropColumn('sync_group_key');
            }
        });
    }
};
