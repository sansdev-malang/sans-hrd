<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_evaluations')) {
            Schema::create('employee_evaluations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_unit_id')->constrained('school_units')->cascadeOnDelete();
                $table->unsignedBigInteger('employee_id')->nullable()->index();
                $table->foreignId('central_employee_id')->nullable()->constrained('central_employees')->nullOnDelete();
                $table->string('employee_name');
                $table->string('employee_niy', 64)->nullable();
                $table->string('employee_email')->nullable()->index();
                $table->date('evaluation_date')->index();
                $table->text('case_title');
                $table->text('evaluation_result');
                $table->text('follow_up');
                $table->string('status', 30)->default('monitoring')->index(); // monitoring | resolved
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['school_unit_id', 'employee_id'], 'emp_eval_unit_emp_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_evaluations');
    }
};
