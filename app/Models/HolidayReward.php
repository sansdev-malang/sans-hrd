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

    /**
     * Build effective holiday date map keyed by unit ID after applying reschedules.
     *
     * @return array<int|string, array<string, string>>
     */
    public static function buildUnitHolidayDatesMap($units = null): array
    {
        $units = $units ?? SchoolUnit::where('is_active', true)->get();
        $holidays = Holiday::with('adjustments')->get();
        $adjustments = HolidayAdjustment::with('holiday')->get();

        $map = [];
        foreach ($units as $unitModel) {
            $uId = (int) $unitModel->id;
            $map[$uId] = [];

            foreach ($holidays as $h) {
                if ($h->is_global) {
                    $map[$uId][$h->original_date->format('Y-m-d')] = $h->name;
                }
            }

            foreach ($adjustments as $adj) {
                if (is_null($adj->school_unit_id) || (int) $adj->school_unit_id === $uId) {
                    $origStr = $adj->original_date->format('Y-m-d');
                    $adjStr = $adj->adjusted_date->format('Y-m-d');
                    if (isset($map[$uId][$origStr])) {
                        unset($map[$uId][$origStr]);
                    }
                    $map[$uId][$adjStr] = $adj->reason ?: ($adj->holiday?->name ?: 'Hari Libur / Pengalihan');
                }
            }
        }

        return $map;
    }

    /**
     * Summarize calendar days vs effective workdays (excluding Sundays and official/rescheduled unit holidays).
     *
     * @param array<int|string, array<string, string>> $unitHolidayDates
     * @return array{calendar_days: int, effective_work_days: int, skipped_sundays: int, skipped_holidays: int, holiday_names: array<int, string>}
     */
    public function summarizeEffectiveWorkdays(array $unitHolidayDates): array
    {
        $start = Carbon::parse($this->start_date)->startOfDay();
        $end = Carbon::parse($this->end_date)->startOfDay();
        $targetUnitIds = array_values(array_map('intval', $this->school_unit_ids ?? []));
        if (empty($targetUnitIds)) {
            $targetUnitIds = array_map('intval', array_keys($unitHolidayDates));
        }

        $calendarDays = 0;
        $effectiveWorkDays = 0;
        $skippedSundays = 0;
        $skippedHolidays = 0;
        $holidayNames = [];

        $cur = $start->copy();
        while ($cur->lte($end)) {
            $calendarDays++;
            $dateStr = $cur->format('Y-m-d');

            if ($cur->dayOfWeek === Carbon::SUNDAY) {
                $skippedSundays++;
                $cur->addDay();
                continue;
            }

            if (! empty($targetUnitIds)) {
                $allUnitsHoliday = true;
                $matchedNames = [];
                foreach ($targetUnitIds as $uId) {
                    if (isset($unitHolidayDates[$uId][$dateStr])) {
                        $matchedNames[] = $unitHolidayDates[$uId][$dateStr];
                    } else {
                        $allUnitsHoliday = false;
                    }
                }
                if ($allUnitsHoliday && ! empty($matchedNames)) {
                    $skippedHolidays++;
                    $holidayNames = array_merge($holidayNames, $matchedNames);
                    $cur->addDay();
                    continue;
                }
            }

            $effectiveWorkDays++;
            $cur->addDay();
        }

        return [
            'calendar_days' => $calendarDays,
            'effective_work_days' => $effectiveWorkDays,
            'skipped_sundays' => $skippedSundays,
            'skipped_holidays' => $skippedHolidays,
            'holiday_names' => array_values(array_unique($holidayNames)),
        ];
    }
}
