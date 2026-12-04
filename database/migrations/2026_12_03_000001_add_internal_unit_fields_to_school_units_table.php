<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_units', function (Blueprint $table) {
            if (! Schema::hasColumn('school_units', 'code')) {
                $table->string('code', 50)->nullable()->after('name');
            }
            if (! Schema::hasColumn('school_units', 'is_internal')) {
                $table->boolean('is_internal')->default(false)->after('is_active');
            }
            $table->string('api_url')->nullable()->change();
            $table->string('api_token')->nullable()->change();
        });

        // Pastikan unit internal PIMPINAN tersedia
        if (! DB::table('school_units')->where('code', 'PIMPINAN')->orWhere('name', 'PIMPINAN')->exists()) {
            DB::table('school_units')->insert([
                'name' => 'PIMPINAN',
                'code' => 'PIMPINAN',
                'api_url' => null,
                'api_token' => null,
                'is_active' => true,
                'is_internal' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('school_units')->where('code', 'PIMPINAN')->where('is_internal', true)->delete();

        Schema::table('school_units', function (Blueprint $table) {
            if (Schema::hasColumn('school_units', 'code')) {
                $table->dropColumn('code');
            }
            if (Schema::hasColumn('school_units', 'is_internal')) {
                $table->dropColumn('is_internal');
            }
        });
    }
};
