<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_school_unit_id')->constrained('school_units')->cascadeOnDelete();
            $table->unsignedBigInteger('from_employee_id');
            $table->foreignId('to_school_unit_id')->constrained('school_units')->cascadeOnDelete();
            $table->unsignedBigInteger('to_employee_id');
            $table->string('employee_name');
            $table->string('employee_niy')->nullable();
            $table->string('employee_email')->nullable();
            $table->string('from_position')->nullable();
            $table->string('to_position')->nullable();
            $table->string('from_employee_type_code')->nullable();
            $table->string('to_employee_type_code')->nullable();
            $table->date('mutation_date');
            $table->string('sk_number')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('mutated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['from_school_unit_id', 'from_employee_id'], 'idx_mut_from_emp');
            $table->index(['to_school_unit_id', 'to_employee_id'], 'idx_mut_to_emp');
            $table->index('mutation_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_mutations');
    }
};
