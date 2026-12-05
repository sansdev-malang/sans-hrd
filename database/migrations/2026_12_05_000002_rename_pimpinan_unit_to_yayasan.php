<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('school_units')
            ->where('is_internal', true)
            ->where(function ($q) {
                $q->where('code', 'PIMPINAN')
                  ->orWhere('name', 'PIMPINAN');
            })
            ->update([
                'name' => 'YAYASAN',
                'code' => 'YAYASAN',
                'updated_at' => now(),
            ]);

        Cache::forget('hrd_employees_all');
        Cache::forget('sd_employees_all');
    }

    public function down(): void
    {
        DB::table('school_units')
            ->where('is_internal', true)
            ->where(function ($q) {
                $q->where('code', 'YAYASAN')
                  ->orWhere('name', 'YAYASAN');
            })
            ->update([
                'name' => 'PIMPINAN',
                'code' => 'PIMPINAN',
                'updated_at' => now(),
            ]);

        Cache::forget('hrd_employees_all');
        Cache::forget('sd_employees_all');
    }
};
