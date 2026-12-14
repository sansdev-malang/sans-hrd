<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{
    protected $fillable = [
        'zkteco_device_id',
        'uid',
        'timestamp',
        'state',
        'type',
        'source',
        'school_unit_id',
        'employee_id',
        'user_id',
        'check_type',
        'notes',
        'local_name',
    ];

    public function device()
    {
        return $this->belongsTo(ZktecoDevice::class, 'zkteco_device_id');
    }

    public function schoolUnit()
    {
        return $this->belongsTo(SchoolUnit::class, 'school_unit_id');
    }
}
