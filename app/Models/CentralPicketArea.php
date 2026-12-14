<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CentralPicketArea extends Model
{
    protected $table = 'central_picket_areas';

    protected $fillable = [
        'school_unit_id',
        'name',
        'jobs',
        'start_time',
        'end_time',
        'duty_hours',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(CentralPicketSchedule::class, 'central_picket_area_id');
    }
}
