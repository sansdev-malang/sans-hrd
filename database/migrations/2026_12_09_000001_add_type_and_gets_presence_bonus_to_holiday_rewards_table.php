<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('holiday_rewards', function (Blueprint $table) {
            $table->string('type', 30)->default('reward')->after('name');
            $table->boolean('gets_presence_bonus')->default(true)->after('employee_ids');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('holiday_rewards', function (Blueprint $table) {
            $table->dropColumn(['type', 'gets_presence_bonus']);
        });
    }
};
