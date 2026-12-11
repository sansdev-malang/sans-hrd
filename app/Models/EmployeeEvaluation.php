<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeEvaluation extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_MONITORING = 'monitoring';
    public const STATUS_RESOLVED = 'resolved';

    public const STATUSES = [
        self::STATUS_MONITORING => 'Dalam Pemantauan',
        self::STATUS_RESOLVED => 'Selesai',
    ];

    protected $fillable = [
        'school_unit_id',
        'employee_id',
        'central_employee_id',
        'employee_name',
        'employee_niy',
        'employee_email',
        'evaluation_date',
        'case_title',
        'evaluation_result',
        'follow_up',
        'status',
        'requires_acknowledgement',
        'acknowledged_at',
        'acknowledged_by_name',
        'synced_to_unit_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'evaluation_date' => 'date',
            'requires_acknowledgement' => 'boolean',
            'acknowledged_at' => 'datetime',
            'synced_to_unit_at' => 'datetime',
        ];
    }

    public function isAcknowledged(): bool
    {
        return ! is_null($this->acknowledged_at);
    }

    public function schoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class);
    }

    public function centralEmployee(): BelongsTo
    {
        return $this->belongsTo(CentralEmployee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
