<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_documents')) {
            Schema::create('employee_documents', function (Blueprint $table) {
                $table->id();
                $table->string('sync_uuid', 64)->nullable()->index();
                $table->foreignId('school_unit_id')->constrained('school_units')->cascadeOnDelete();
                $table->unsignedBigInteger('employee_id')->nullable()->index();
                $table->foreignId('central_employee_id')->nullable()->constrained('central_employees')->nullOnDelete();
                $table->string('employee_email')->nullable()->index();
                $table->string('category', 30)->index(); // diploma | sk | other
                $table->string('level', 20)->nullable()->index(); // sd | smp | sma | d3 | s1 | s2 | s3
                $table->string('title');
                $table->string('document_number', 120)->nullable();
                $table->date('document_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('file_path');
                $table->string('original_filename')->nullable();
                $table->string('mime_type', 100)->default('application/pdf');
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('uploaded_by', 30)->default('hrd'); // hrd | unit
                $table->timestamp('uploaded_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_documents');
    }
};
