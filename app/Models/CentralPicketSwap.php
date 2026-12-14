<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentralPicketSwap extends Model
{
    protected $table = 'central_picket_swaps';

    protected $fillable = [
        'school_unit_id',
        'requester_id',
        'requested_date',
        'target_employee_id',
        'target_date',
        'status',
        'notes',
        'approved_by_id',
    ];

    protected $casts = [
        'requested_date' => 'date',
        'target_date' => 'date',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(CentralEmployee::class, 'requester_id');
    }

    public function targetEmployee(): BelongsTo
    {
        return $this->belongsTo(CentralEmployee::class, 'target_employee_id');
    }
}
