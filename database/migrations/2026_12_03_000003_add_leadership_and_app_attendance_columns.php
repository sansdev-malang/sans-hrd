<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'central_employee_id')) {
                $table->unsignedBigInteger('central_employee_id')->nullable()->after('role')->index();
            }
            if (! Schema::hasColumn('users', 'linked_school_unit_id')) {
                $table->unsignedBigInteger('linked_school_unit_id')->nullable()->after('central_employee_id')->index();
            }
            if (! Schema::hasColumn('users', 'linked_employee_id')) {
                $table->unsignedBigInteger('linked_employee_id')->nullable()->after('linked_school_unit_id')->index();
            }
        });

        Schema::table('attendance_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('zkteco_device_id')->nullable()->change();
            if (! Schema::hasColumn('attendance_logs', 'source')) {
                $table->string('source', 20)->default('machine')->after('type');
            }
            if (! Schema::hasColumn('attendance_logs', 'school_unit_id')) {
                $table->unsignedBigInteger('school_unit_id')->nullable()->after('source')->index();
            }
            if (! Schema::hasColumn('attendance_logs', 'employee_id')) {
                $table->unsignedBigInteger('employee_id')->nullable()->after('school_unit_id')->index();
            }
            if (! Schema::hasColumn('attendance_logs', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('employee_id')->index();
            }
            if (! Schema::hasColumn('attendance_logs', 'check_type')) {
                $table->string('check_type', 10)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('attendance_logs', 'notes')) {
                $table->text('notes')->nullable()->after('check_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('attendance_logs', function (Blueprint $table) {
            foreach (['notes', 'check_type', 'user_id', 'employee_id', 'school_unit_id', 'source'] as $col) {
                if (Schema::hasColumn('attendance_logs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            foreach (['linked_employee_id', 'linked_school_unit_id', 'central_employee_id'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
