<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class UnitAppAttendanceSetting extends Model
{
    public const MODE_BOTH = 'both';
    public const MODE_IN = 'in';
    public const MODE_OUT = 'out';

    public const WINDOW_DURATION = 'duration';
    public const WINDOW_SCHEDULE = 'schedule';

    public const MODES = [
        self::MODE_BOTH => 'Check-In & Check-Out',
        self::MODE_IN => 'Check-In Saja',
        self::MODE_OUT => 'Check-Out Saja',
    ];

    protected $fillable = [
        'school_unit_id',
        'is_active',
        'allowed_mode',
        'window_mode',
        'duration_hours',
        'start_at',
        'end_at',
        'notes',
        'updated_by_user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'duration_hours' => 'float',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function schoolUnit()
    {
        return $this->belongsTo(SchoolUnit::class);
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function isCurrentlyOpen(?Carbon $now = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = $this->normalizeNow($now);

        if ($this->start_at && $now->lt($this->start_at->copy()->timezone('Asia/Jakarta'))) {
            return false;
        }

        if ($this->end_at && $now->gt($this->end_at->copy()->timezone('Asia/Jakarta'))) {
            return false;
        }

        return true;
    }

    public function isScheduledFuture(?Carbon $now = null): bool
    {
        if (! $this->is_active || ! $this->start_at) {
            return false;
        }

        $now = $this->normalizeNow($now);

        return $now->lt($this->start_at->copy()->timezone('Asia/Jakarta'));
    }

    public function isExpired(?Carbon $now = null): bool
    {
        if (! $this->is_active || ! $this->end_at) {
            return false;
        }

        $now = $this->normalizeNow($now);

        return $now->gt($this->end_at->copy()->timezone('Asia/Jakarta'));
    }

    public function allowCheckin(?Carbon $now = null): bool
    {
        return $this->isCurrentlyOpen($now) && in_array($this->allowed_mode, [self::MODE_IN, self::MODE_BOTH], true);
    }

    public function allowCheckout(?Carbon $now = null): bool
    {
        return $this->isCurrentlyOpen($now) && in_array($this->allowed_mode, [self::MODE_OUT, self::MODE_BOTH], true);
    }

    public function getRemainingMinutes(?Carbon $now = null): ?int
    {
        if (! $this->isCurrentlyOpen($now) || ! $this->end_at) {
            return null;
        }

        $now = $this->normalizeNow($now);
        $end = $this->end_at->copy()->timezone('Asia/Jakarta');

        return max(0, (int) ceil($now->diffInSeconds($end, false) / 60));
    }

    public function modeLabel(): string
    {
        return self::MODES[$this->allowed_mode] ?? self::MODES[self::MODE_BOTH];
    }

    public static function closedPayload(): array
    {
        return [
            'is_open' => false,
            'is_active' => false,
            'is_scheduled_future' => false,
            'is_expired' => false,
            'allowed_mode' => self::MODE_BOTH,
            'mode_label' => self::MODES[self::MODE_BOTH],
            'allow_checkin' => false,
            'allow_checkout' => false,
            'window_mode' => self::WINDOW_DURATION,
            'duration_hours' => null,
            'start_at' => null,
            'end_at' => null,
            'start_at_formatted' => null,
            'end_at_formatted' => null,
            'remaining_minutes' => null,
            'notes' => null,
        ];
    }

    public function toApiPayload(?Carbon $now = null): array
    {
        $now = $this->normalizeNow($now);
        $isOpen = $this->isCurrentlyOpen($now);
        $startAt = $this->start_at?->copy()->timezone('Asia/Jakarta');
        $endAt = $this->end_at?->copy()->timezone('Asia/Jakarta');

        return [
            'is_open' => $isOpen,
            'is_active' => (bool) $this->is_active,
            'is_scheduled_future' => $this->isScheduledFuture($now),
            'is_expired' => $this->isExpired($now),
            'allowed_mode' => $this->allowed_mode ?: self::MODE_BOTH,
            'mode_label' => $this->modeLabel(),
            'allow_checkin' => $isOpen && in_array($this->allowed_mode, [self::MODE_IN, self::MODE_BOTH], true),
            'allow_checkout' => $isOpen && in_array($this->allowed_mode, [self::MODE_OUT, self::MODE_BOTH], true),
            'window_mode' => $this->window_mode ?: self::WINDOW_DURATION,
            'duration_hours' => $this->duration_hours,
            'start_at' => $startAt?->format('Y-m-d H:i:s'),
            'end_at' => $endAt?->format('Y-m-d H:i:s'),
            'start_at_formatted' => $startAt?->translatedFormat('d M Y, H:i') . ($startAt ? ' WIB' : ''),
            'end_at_formatted' => $endAt?->translatedFormat('d M Y, H:i') . ($endAt ? ' WIB' : ''),
            'remaining_minutes' => $this->getRemainingMinutes($now),
            'notes' => $this->notes,
        ];
    }

    protected function normalizeNow(?Carbon $now = null): Carbon
    {
        return ($now ? $now->copy() : Carbon::now('Asia/Jakarta'))->timezone('Asia/Jakarta');
    }
}
