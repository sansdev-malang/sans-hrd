<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_unit_id')->index();
            $table->unsignedBigInteger('employee_id')->index();
            $table->boolean('allow_machine_attendance')->default(true);
            $table->boolean('allow_app_attendance')->default(true);
            $table->boolean('allow_app_checkin')->default(true);
            $table->boolean('allow_app_checkout')->default(true);
            $table->timestamps();

            $table->unique(['school_unit_id', 'employee_id'], 'emp_att_settings_unit_emp_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_attendance_settings');
    }
};
