<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_evaluations')) {
            Schema::table('employee_evaluations', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_evaluations', 'acknowledged_at')) {
                    $table->timestamp('acknowledged_at')->nullable()->index()->after('status');
                }
                if (! Schema::hasColumn('employee_evaluations', 'acknowledged_by_name')) {
                    $table->string('acknowledged_by_name')->nullable()->after('acknowledged_at');
                }
                if (! Schema::hasColumn('employee_evaluations', 'synced_to_unit_at')) {
                    $table->timestamp('synced_to_unit_at')->nullable()->after('acknowledged_by_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employee_evaluations')) {
            Schema::table('employee_evaluations', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('employee_evaluations', 'acknowledged_at') ? 'acknowledged_at' : null,
                    Schema::hasColumn('employee_evaluations', 'acknowledged_by_name') ? 'acknowledged_by_name' : null,
                    Schema::hasColumn('employee_evaluations', 'synced_to_unit_at') ? 'synced_to_unit_at' : null,
                ]));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
