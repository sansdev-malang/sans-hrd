<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDocument extends Model
{
    use HasFactory;

    public const CATEGORY_DIPLOMA = 'diploma';
    public const CATEGORY_SK = 'sk';
    public const CATEGORY_OTHER = 'other';

    protected $fillable = [
        'sync_uuid',
        'school_unit_id',
        'employee_id',
        'central_employee_id',
        'employee_email',
        'category',
        'level',
        'title',
        'document_number',
        'document_date',
        'notes',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'uploaded_by',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'uploaded_at' => 'datetime',
            'file_size' => 'integer',
        ];
    }

    public function schoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class);
    }

    public function centralEmployee(): BelongsTo
    {
        return $this->belongsTo(CentralEmployee::class);
    }

    public function isPdf(): bool
    {
        return strtolower((string) $this->mime_type) === 'application/pdf'
            || str_ends_with(strtolower((string) $this->file_path), '.pdf');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) ($this->file_size ?? 0);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return number_format(max(1, $bytes / 1024), 0) . ' KB';
    }
}
