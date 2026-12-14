<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_app_attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_unit_id')->unique();
            $table->boolean('is_active')->default(false);
            $table->string('allowed_mode', 15)->default('both'); // 'in', 'out', 'both'
            $table->string('window_mode', 20)->default('duration'); // 'duration', 'schedule'
            $table->decimal('duration_hours', 5, 2)->nullable();
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('updated_by_user_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_app_attendance_settings');
    }
};
