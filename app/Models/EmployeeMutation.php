<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeMutation extends Model
{
    use HasFactory;

    protected $fillable = [
        'from_school_unit_id',
        'from_employee_id',
        'to_school_unit_id',
        'to_employee_id',
        'employee_name',
        'employee_niy',
        'employee_email',
        'from_position',
        'to_position',
        'from_employee_type_code',
        'to_employee_type_code',
        'mutation_date',
        'sk_number',
        'notes',
        'mutated_by',
    ];

    protected function casts(): array
    {
        return [
            'mutation_date' => 'date',
        ];
    }

    public function fromSchoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'from_school_unit_id');
    }

    public function toSchoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'to_school_unit_id');
    }

    public function mutatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mutated_by');
    }
}
