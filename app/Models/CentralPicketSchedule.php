<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentralPicketSchedule extends Model
{
    protected $table = 'central_picket_schedules';

    protected $fillable = [
        'school_unit_id',
        'central_picket_area_id',
        'day_of_week',
        'central_employee_id',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function picketArea(): BelongsTo
    {
        return $this->belongsTo(CentralPicketArea::class, 'central_picket_area_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(CentralEmployee::class, 'central_employee_id');
    }
}
