<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('central_employees') && ! Schema::hasColumn('central_employees', 'deleted_at')) {
            Schema::table('central_employees', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('central_employees') && Schema::hasColumn('central_employees', 'deleted_at')) {
            Schema::table('central_employees', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
