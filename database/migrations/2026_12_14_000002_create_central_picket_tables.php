<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('central_picket_areas')) {
            Schema::create('central_picket_areas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_unit_id')->index();
                $table->string('name');
                $table->text('jobs')->nullable();
                $table->time('start_time')->default('06:30:00');
                $table->time('end_time')->default('07:00:00');
                $table->string('duty_hours')->nullable()->default('06:30 - 07:00');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('central_picket_schedules')) {
            Schema::create('central_picket_schedules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_unit_id')->index();
                $table->foreignId('central_picket_area_id')->constrained('central_picket_areas')->onDelete('cascade');
                $table->tinyInteger('day_of_week')->comment('1 = Senin, ..., 6 = Sabtu');
                $table->foreignId('central_employee_id')->constrained('central_employees')->onDelete('cascade');
                $table->date('start_date')->nullable()->index();
                $table->date('end_date')->nullable()->index();
                $table->timestamps();

                $table->unique(['central_picket_area_id', 'day_of_week', 'central_employee_id'], 'central_picket_sched_unique');
            });
        }

        if (! Schema::hasTable('central_picket_swaps')) {
            Schema::create('central_picket_swaps', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_unit_id')->index();
                $table->foreignId('requester_id')->constrained('central_employees')->onDelete('cascade');
                $table->date('requested_date');
                $table->foreignId('target_employee_id')->constrained('central_employees')->onDelete('cascade');
                $table->date('target_date');
                $table->enum('status', ['pending', 'approved_by_target', 'approved', 'rejected'])->default('pending');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('central_picket_swaps');
        Schema::dropIfExists('central_picket_schedules');
        Schema::dropIfExists('central_picket_areas');
    }
};
