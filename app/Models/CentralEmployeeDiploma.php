<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentralEmployeeDiploma extends Model
{
    use HasFactory;

    public const LEVELS = [
        'sd' => 'SD / MI',
        'smp' => 'SMP / MTs',
        'sma' => 'SMA / SMK / MA',
        'd3' => 'D1 / D2 / D3',
        's1' => 'S1 / D4',
        's2' => 'S2 (Magister)',
        's3' => 'S3 (Doktor)',
    ];

    protected $fillable = [
        'central_employee_id',
        'level',
        'institution_name',
        'graduation_year',
        'diploma_number',
        'file_path',
        'original_filename',
        'file_size',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'file_size' => 'integer',
        ];
    }

    public function centralEmployee(): BelongsTo
    {
        return $this->belongsTo(CentralEmployee::class);
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level] ?? strtoupper($this->level);
    }
}
