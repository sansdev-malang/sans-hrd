<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HolidayReward extends Model
{
    use HasFactory;

    public const TYPE_REWARD = 'reward';
    public const TYPE_ANNUAL_LEAVE = 'annual_leave';

    protected $fillable = [
        'name',
        'type',
        'start_date',
        'end_date',
        'school_unit_ids',
        'employee_ids',
        'gets_presence_bonus',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'school_unit_ids' => 'array',
        'employee_ids' => 'array',
        'gets_presence_bonus' => 'boolean',
    ];

    public function isReward(): bool
    {
        return ($this->type ?? self::TYPE_REWARD) === self::TYPE_REWARD;
    }

    public function isAnnualLeave(): bool
    {
        return ($this->type ?? self::TYPE_REWARD) === self::TYPE_ANNUAL_LEAVE;
    }

    public function earnsPresenceBonus(): bool
    {
        return (bool) $this->gets_presence_bonus;
    }

    /**
     * Check if this reward holiday applies to a given date.
     */
    public function appliesToDate(string|Carbon $date): bool
    {
        $dateStr = $date instanceof Carbon ? $date->format('Y-m-d') : substr($date, 0, 10);
        $startStr = $this->start_date instanceof Carbon ? $this->start_date->format('Y-m-d') : substr($this->start_date, 0, 10);
        $endStr = $this->end_date instanceof Carbon ? $this->end_date->format('Y-m-d') : substr($this->end_date, 0, 10);

        return $dateStr >= $startStr && $dateStr <= $endStr;
    }

    /**
     * Check if this reward holiday applies to a specific employee in a unit.
     */
    public function appliesToEmployee(int|string|null $unitId, int|string|null $empId): bool
    {
        $unitIds = $this->school_unit_ids ?? [];
        if (!empty($unitIds)) {
            $unitIdsStr = array_map('strval', $unitIds);
            if (!in_array((string) $unitId, $unitIdsStr, true)) {
                return false;
            }
        }

        $empIds = $this->employee_ids ?? [];
        // If employee list is empty, applies to ALL employees in the selected units
        if (empty($empIds)) {
            return true;
        }

        $compositeKey = $unitId . '_' . $empId;
        $empIdsStr = array_map('strval', $empIds);

        return in_array((string) $compositeKey, $empIdsStr, true)
            || in_array((string) $empId, $empIdsStr, true);
    }

    /**
     * Resolve active Holiday Reward and/or Annual Leave entry for an employee on a given date.
     *
     * @param iterable<int, self> $entries
     * @return array{is_reward: bool, reward_name: ?string, reward_gets_bonus: bool, is_annual_leave: bool, annual_leave_name: ?string, annual_leave_gets_bonus: bool}
     */
    public static function resolveForEmployeeDate(iterable $entries, string $dateStr, int|string|null $unitId, int|string|null $empId): array
    {
        $isReward = false;
        $rewardName = null;
        $rewardGetsBonus = false;
        $isAnnualLeave = false;
        $annualLeaveName = null;
        $annualLeaveGetsBonus = false;

        foreach ($entries as $entry) {
            if (! $entry->appliesToDate($dateStr) || ! $entry->appliesToEmployee($unitId, $empId)) {
                continue;
            }

            if ($entry->isReward() && ! $isReward) {
                $isReward = true;
                $rewardName = $entry->name;
                $rewardGetsBonus = (bool) $entry->gets_presence_bonus;
            } elseif ($entry->isAnnualLeave() && ! $isAnnualLeave) {
                $isAnnualLeave = true;
                $annualLeaveName = $entry->name;
                $annualLeaveGetsBonus = (bool) $entry->gets_presence_bonus;
            }

            if ($isReward) {
                break;
            }
        }

        return [
            'is_reward' => $isReward,
            'reward_name' => $rewardName,
            'reward_gets_bonus' => $isReward && $rewardGetsBonus,
            'is_annual_leave' => ! $isReward && $isAnnualLeave,
            'annual_leave_name' => $annualLeaveName,
            'annual_leave_gets_bonus' => ! $isReward && $isAnnualLeave && $annualLeaveGetsBonus,
        ];
    }
}
