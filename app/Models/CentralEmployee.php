<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class CentralEmployee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'school_unit_id',
        'linked_school_unit_id',
        'linked_employee_id',
        'front_title',
        'name',
        'back_title',
        'email',
        'employee_type_code',
        'gender',
        'birth_place',
        'birth_date',
        'nik',
        'niy',
        'nuptk',
        'no_ukg',
        'nrg',
        'pangkat_golongan',
        'last_education',
        'major',
        'position',
        'additional_position',
        'task_start_date',
        'employment_status',
        'appointment_date',
        'last_sk_date',
        'last_sk_number',
        'work_period',
        'address',
        'phone',
        'notes',
        'zkteco_uid',
        'legacy_zkteco_uid',
        'photo',
        'status',
    ];

    protected $appends = ['raw_name', 'full_name', 'photo_url'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'task_start_date' => 'date',
            'appointment_date' => 'date',
            'last_sk_date' => 'date',
        ];
    }

    public function schoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class);
    }

    public function linkedSchoolUnit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'linked_school_unit_id');
    }

    public function diplomas(): HasMany
    {
        return $this->hasMany(CentralEmployeeDiploma::class);
    }

    public function employeeDocuments(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'central_employee_id');
    }

    public function getRawNameAttribute(): string
    {
        return (string) ($this->attributes['name'] ?? '');
    }

    public function getFullNameAttribute(): string
    {
        $front = ! empty($this->front_title) ? trim($this->front_title) . ' ' : '';
        $rawBack = trim((string) ($this->back_title ?? ''));
        $back = ($rawBack !== '' && strcasecmp($rawBack, 'Sans.') !== 0 && strcasecmp($rawBack, 'Sans') !== 0)
            ? ', ' . $rawBack
            : '';

        return $front . $this->raw_name . $back;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (empty($this->photo)) {
            return null;
        }

        if (filter_var($this->photo, FILTER_VALIDATE_URL)) {
            return $this->photo;
        }

        return asset('storage/' . ltrim($this->photo, '/'));
    }

    public function isLinkedUnitEmployee(): bool
    {
        return ! empty($this->linked_school_unit_id) && ! empty($this->linked_employee_id);
    }

    /**
     * Format data pegawai internal agar kompatibel penuh dengan struktur SchoolUnitService.
     */
    public function toHrdArray(?SchoolUnit $unit = null, ?array $linkedUnitEmployee = null): array
    {
        $unitObj = $unit ?: $this->schoolUnit;
        $typeMap = [
            'teacher' => ['code' => 'teacher', 'name' => 'Guru'],
            'employee' => ['code' => 'employee', 'name' => 'Staf / Karyawan'],
            'management' => ['code' => 'management', 'name' => 'Manajemen'],
            'pimpinan' => ['code' => 'pimpinan', 'name' => 'Pimpinan'],
        ];

        $isLinked = $this->isLinkedUnitEmployee() && $linkedUnitEmployee;
        $src = $isLinked ? $linkedUnitEmployee : [];

        $diplomas = $isLinked
            ? ($src['diplomas'] ?? [])
            : $this->diplomas->map(fn ($d) => [
                'id' => $d->id,
                'level' => $d->level,
                'level_label' => $d->level_label,
                'institution_name' => $d->institution_name,
                'graduation_year' => $d->graduation_year,
                'diploma_number' => $d->diploma_number,
                'original_filename' => $d->original_filename,
                'file_size' => $d->file_size,
                'uploaded_at' => $d->uploaded_at?->toIso8601String(),
                'is_central' => true,
            ])->values()->all();

        $typeCode = $isLinked
            ? ($src['employee_type']['code'] ?? $this->employee_type_code ?? 'management')
            : ($this->employee_type_code ?: 'management');

        return [
            'id' => $this->id,
            'central_employee_id' => $this->id,
            'is_central' => true,
            'is_linked_unit_employee' => $isLinked,
            'linked_school_unit_id' => $this->linked_school_unit_id,
            'linked_employee_id' => $this->linked_employee_id,
            'linked_unit_name' => $src['unit_name'] ?? $this->linkedSchoolUnit?->name,
            'unit_id' => $this->school_unit_id,
            'unit_name' => $unitObj?->name ?? 'YAYASAN',
            'unit_url' => $isLinked ? ($src['unit_url'] ?? url('/')) : url('/'),
            'unit' => strtolower((string) ($unitObj?->code ?: $unitObj?->name ?: 'yayasan')),
            'front_title' => $isLinked ? ($src['front_title'] ?? $this->front_title) : $this->front_title,
            'name' => $isLinked ? ($src['name'] ?? $this->full_name) : $this->full_name,
            'raw_name' => $isLinked ? ($src['raw_name'] ?? $src['name'] ?? $this->raw_name) : $this->raw_name,
            'back_title' => $isLinked ? ($src['back_title'] ?? $this->back_title) : $this->back_title,
            'email' => $isLinked ? ($src['email'] ?? $this->email) : $this->email,
            'gender' => $isLinked ? ($src['gender'] ?? $this->gender) : $this->gender,
            'birth_place' => $isLinked ? ($src['birth_place'] ?? $this->birth_place) : $this->birth_place,
            'birth_date' => $isLinked ? ($src['birth_date'] ?? null) : $this->birth_date?->format('Y-m-d'),
            'nik' => $isLinked ? ($src['nik'] ?? $this->nik) : $this->nik,
            'niy' => $isLinked ? ($src['niy'] ?? $this->niy) : $this->niy,
            'nuptk' => $isLinked ? ($src['nuptk'] ?? $this->nuptk) : $this->nuptk,
            'nuptk_nip_nik' => $isLinked ? ($src['nuptk'] ?? $src['niy'] ?? $src['nik'] ?? '-') : ($this->nuptk ?: ($this->niy ?: ($this->nik ?: '-'))),
            'no_ukg' => $isLinked ? ($src['no_ukg'] ?? $this->no_ukg) : $this->no_ukg,
            'nrg' => $isLinked ? ($src['nrg'] ?? $this->nrg) : $this->nrg,
            'pangkat_golongan' => $isLinked ? ($src['pangkat_golongan'] ?? $this->pangkat_golongan) : $this->pangkat_golongan,
            'last_education' => $isLinked ? ($src['last_education'] ?? $this->last_education) : $this->last_education,
            'major' => $isLinked ? ($src['major'] ?? $this->major) : $this->major,
            'position' => $isLinked ? ($this->position ?: ($src['position'] ?? null)) : $this->position,
            'additional_position' => $isLinked ? ($this->additional_position ?: ($src['additional_position'] ?? null)) : $this->additional_position,
            'task_start_date' => $isLinked ? ($src['task_start_date'] ?? null) : $this->task_start_date?->format('Y-m-d'),
            'employment_status' => $isLinked ? ($src['employment_status'] ?? $this->employment_status) : $this->employment_status,
            'appointment_date' => $isLinked ? ($src['appointment_date'] ?? null) : $this->appointment_date?->format('Y-m-d'),
            'last_sk_date' => $isLinked ? ($src['last_sk_date'] ?? null) : $this->last_sk_date?->format('Y-m-d'),
            'last_sk_number' => $isLinked ? ($src['last_sk_number'] ?? $this->last_sk_number) : $this->last_sk_number,
            'work_period' => $isLinked ? ($src['work_period'] ?? $this->work_period) : $this->work_period,
            'address' => $isLinked ? ($src['address'] ?? $this->address) : $this->address,
            'phone' => $isLinked ? ($src['phone'] ?? $this->phone) : $this->phone,
            'notes' => $this->notes,
            'zkteco_uid' => $isLinked ? ($src['zkteco_uid'] ?? $this->zkteco_uid) : $this->zkteco_uid,
            'legacy_zkteco_uid' => $this->legacy_zkteco_uid,
            'photo' => $isLinked ? ($src['photo'] ?? $this->photo) : $this->photo,
            'photo_url' => $isLinked ? ($src['photo_url'] ?? $this->photo_url) : $this->photo_url,
            'status' => $isLinked ? ($src['status'] ?? $this->status) : $this->status,
            'employee_type' => $isLinked ? ($src['employee_type'] ?? ($typeMap[$typeCode] ?? $typeMap['management'])) : ($typeMap[$typeCode] ?? $typeMap['management']),
            'diplomas' => $diplomas,
        ];
    }
}
