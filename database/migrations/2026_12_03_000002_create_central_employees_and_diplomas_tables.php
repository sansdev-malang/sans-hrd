<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('central_employees')) {
            Schema::create('central_employees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_unit_id')->constrained('school_units')->cascadeOnDelete();
                $table->unsignedBigInteger('linked_school_unit_id')->nullable()->index();
                $table->unsignedBigInteger('linked_employee_id')->nullable()->index();

                $table->string('front_title', 50)->nullable();
                $table->string('name');
                $table->string('back_title', 50)->nullable();
                $table->string('email')->nullable();
                $table->string('employee_type_code', 50)->default('management');
                $table->string('gender', 20)->default('Male');
                $table->string('birth_place')->nullable();
                $table->date('birth_date')->nullable();
                $table->string('nik')->nullable();
                $table->string('niy')->nullable();
                $table->string('nuptk')->nullable();
                $table->string('no_ukg')->nullable();
                $table->string('nrg')->nullable();
                $table->string('pangkat_golongan')->nullable();
                $table->string('last_education')->nullable();
                $table->string('major')->nullable();
                $table->string('position')->nullable();
                $table->string('additional_position')->nullable();
                $table->date('task_start_date')->nullable();
                $table->string('employment_status')->nullable();
                $table->date('appointment_date')->nullable();
                $table->date('last_sk_date')->nullable();
                $table->string('last_sk_number')->nullable();
                $table->string('work_period')->nullable();
                $table->text('address')->nullable();
                $table->string('phone')->nullable();
                $table->text('notes')->nullable();
                $table->string('zkteco_uid')->nullable()->index();
                $table->string('legacy_zkteco_uid')->nullable()->index();
                $table->string('photo')->nullable();
                $table->string('status', 30)->default('Active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('central_employee_diplomas')) {
            Schema::create('central_employee_diplomas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('central_employee_id')->constrained('central_employees')->cascadeOnDelete();
                $table->string('level', 20);
                $table->string('institution_name')->nullable();
                $table->string('graduation_year', 10)->nullable();
                $table->string('diploma_number')->nullable();
                $table->string('file_path');
                $table->string('original_filename')->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamps();

                $table->unique(['central_employee_id', 'level']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('central_employee_diplomas');
        Schema::dropIfExists('central_employees');
    }
};
