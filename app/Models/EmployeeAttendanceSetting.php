<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeAttendanceSetting extends Model
{
    protected $fillable = [
        'school_unit_id',
        'employee_id',
        'allow_machine_attendance',
        'allow_app_attendance',
        'allow_app_checkin',
        'allow_app_checkout',
    ];

    protected function casts(): array
    {
        return [
            'school_unit_id' => 'integer',
            'employee_id' => 'integer',
            'allow_machine_attendance' => 'boolean',
            'allow_app_attendance' => 'boolean',
            'allow_app_checkin' => 'boolean',
            'allow_app_checkout' => 'boolean',
        ];
    }

    /**
     * Load all attendance settings keyed by "{school_unit_id}-{employee_id}".
     *
     * @return array<string, self>
     */
    public static function resolveMap(): array
    {
        return static::all()
            ->keyBy(fn (self $s) => $s->school_unit_id . '-' . $s->employee_id)
            ->all();
    }

    /**
     * Normalize setting flags with backward-compatible true defaults.
     *
     * @return array{
     *     allow_machine_attendance: bool,
     *     allow_app_attendance: bool,
     *     allow_app_checkin: bool,
     *     allow_app_checkout: bool
     * }
     */
    public static function extractFlags(?self $setting): array
    {
        if (! $setting) {
            return [
                'allow_machine_attendance' => true,
                'allow_app_attendance' => true,
                'allow_app_checkin' => true,
                'allow_app_checkout' => true,
            ];
        }

        $allowApp = (bool) $setting->allow_app_attendance;

        return [
            'allow_machine_attendance' => (bool) $setting->allow_machine_attendance,
            'allow_app_attendance' => $allowApp,
            'allow_app_checkin' => $allowApp ? (bool) $setting->allow_app_checkin : false,
            'allow_app_checkout' => $allowApp ? (bool) $setting->allow_app_checkout : false,
        ];
    }

    /**
     * Persist attendance method permissions for a canonical (school_unit_id, employee_id).
     */
    public static function syncForEmployee(
        int $unitId,
        int $employeeId,
        bool $allowMachine,
        bool $allowApp,
        bool $allowCheckin,
        bool $allowCheckout
    ): self {
        return static::updateOrCreate(
            [
                'school_unit_id' => $unitId,
                'employee_id' => $employeeId,
            ],
            [
                'allow_machine_attendance' => $allowMachine,
                'allow_app_attendance' => $allowApp,
                'allow_app_checkin' => $allowApp ? $allowCheckin : false,
                'allow_app_checkout' => $allowApp ? $allowCheckout : false,
            ]
        );
    }
}
