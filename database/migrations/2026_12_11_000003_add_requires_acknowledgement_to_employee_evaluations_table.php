<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_evaluations') && ! Schema::hasColumn('employee_evaluations', 'requires_acknowledgement')) {
            Schema::table('employee_evaluations', function (Blueprint $table) {
                $table->boolean('requires_acknowledgement')->default(true)->index()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employee_evaluations') && Schema::hasColumn('employee_evaluations', 'requires_acknowledgement')) {
            Schema::table('employee_evaluations', function (Blueprint $table) {
                $table->dropColumn('requires_acknowledgement');
            });
        }
    }
};
