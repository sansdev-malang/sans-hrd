<?php

namespace App\Support;

use App\Models\AttendanceLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceEmployeeHelper
{
    /**
     * Prepare employee collection:
     * - Deduplicate linked unit employees when no unit filter is applied.
     * - Remap linked employees' unit_id & id to their home unit so shifts, leaves, and bonuses match cleanly.
     * - Assign fallback 'effective_uid' ('APP-{unit}-{emp}') when zkteco_uid is absent.
     */
    public static function prepareCollection(Collection $employees, $unitFilter = null): Collection
    {
        if (empty($unitFilter)) {
            $employees = $employees->filter(fn ($emp) => empty($emp['is_linked_unit_employee']));
        }

        return $employees->map(function ($emp) {
            if (! empty($emp['is_linked_unit_employee']) && ! empty($emp['linked_school_unit_id']) && ! empty($emp['linked_employee_id'])) {
                $emp['pimpinan_unit_id'] = $emp['unit_id'] ?? null;
                $emp['pimpinan_employee_id'] = $emp['id'] ?? null;
                $emp['unit_id'] = (int) $emp['linked_school_unit_id'];
                $emp['id'] = (int) $emp['linked_employee_id'];
            }

            $emp['effective_uid'] = ! empty($emp['zkteco_uid'])
                ? (string) $emp['zkteco_uid']
                : 'APP-' . ($emp['unit_id'] ?? 0) . '-' . ($emp['id'] ?? 0);

            return $emp;
        })->values();
    }

    /**
     * Query all AttendanceLogs matching candidate ZKTeco UIDs OR App (school_unit_id, employee_id).
     */
    public static function queryLogsForEmployees(Collection $employees, string $startDatetime, string $endDatetime): Collection
    {
        $allUids = [];
        $unitIds = [];
        $empIds = [];

        foreach ($employees as $emp) {
            $uId = (int) ($emp['unit_id'] ?? 0);
            $eId = (int) ($emp['id'] ?? 0);
            if (! empty($emp['zkteco_uid'])) {
                $allUids[] = (string) $emp['zkteco_uid'];
            }
            if ($uId && $eId) {
                $allUids[] = 'APP-' . $uId . '-' . $eId;
                $unitIds[] = $uId;
                $empIds[] = $eId;
            }
        }

        $allUids = array_values(array_unique($allUids));
        $unitIds = array_values(array_unique($unitIds));
        $empIds = array_values(array_unique($empIds));

        if (empty($allUids) && empty($empIds)) {
            return collect();
        }

        return AttendanceLog::with('device')
            ->whereBetween('timestamp', [$startDatetime, $endDatetime])
            ->where(function ($q) use ($allUids, $unitIds, $empIds) {
                if (! empty($allUids)) {
                    $q->whereIn('uid', $allUids);
                }
                if (! empty($unitIds) && ! empty($empIds)) {
                    $q->orWhere(function ($q2) use ($unitIds, $empIds) {
                        $q2->whereIn('school_unit_id', $unitIds)
                           ->whereIn('employee_id', $empIds);
                    });
                }
            })
            ->orderBy('timestamp', 'asc')
            ->get();
    }

    /**
     * Build map: effective_uid => sorted array of timestamp strings ('Y-m-d H:i:s').
     */
    public static function mapTimestampArraysByEffectiveUid(Collection $employees, string $startDatetime, string $endDatetime): array
    {
        $rawLogs = self::queryLogsForEmployees($employees, $startDatetime, $endDatetime);

        $uidToEffective = [];
        $targetToEffective = [];
        foreach ($employees as $emp) {
            $effUid = $emp['effective_uid'] ?? (! empty($emp['zkteco_uid']) ? (string) $emp['zkteco_uid'] : 'APP-' . ($emp['unit_id'] ?? 0) . '-' . ($emp['id'] ?? 0));
            if (! empty($emp['zkteco_uid'])) {
                $uidToEffective[(string) $emp['zkteco_uid']][] = $effUid;
            }
            if (! empty($emp['unit_id']) && ! empty($emp['id'])) {
                $appUid = 'APP-' . $emp['unit_id'] . '-' . $emp['id'];
                $uidToEffective[$appUid][] = $effUid;
                $targetToEffective[$emp['unit_id'] . '_' . $emp['id']] = $effUid;
            }
        }

        $attendanceLogs = [];
        foreach ($rawLogs as $log) {
            $tsStr = $log->timestamp instanceof Carbon ? $log->timestamp->format('Y-m-d H:i:s') : (string) $log->timestamp;
            $targets = [];

            if (! empty($log->uid) && isset($uidToEffective[(string) $log->uid])) {
                $targets = array_merge($targets, $uidToEffective[(string) $log->uid]);
            }
            if ($log->school_unit_id && $log->employee_id) {
                $tk = $log->school_unit_id . '_' . $log->employee_id;
                if (isset($targetToEffective[$tk])) {
                    $targets[] = $targetToEffective[$tk];
                }
            }

            foreach (array_unique($targets) as $effUid) {
                $attendanceLogs[$effUid][] = $tsStr;
            }
        }

        foreach ($attendanceLogs as &$uLogs) {
            $uLogs = array_values(array_unique($uLogs));
            sort($uLogs);
        }

        return $attendanceLogs;
    }

    /**
     * Build Collection grouped by "{effective_uid}_{YYYY-MM-DD}" => Collection<AttendanceLog>
     * (used by percentage reports).
     */
    public static function mapDailyLogsByEffectiveUid(Collection $employees, string $startDatetime, string $endDatetime): Collection
    {
        $rawLogs = self::queryLogsForEmployees($employees, $startDatetime, $endDatetime);

        $uidToEffective = [];
        $targetToEffective = [];
        foreach ($employees as $emp) {
            $effUid = $emp['effective_uid'] ?? (! empty($emp['zkteco_uid']) ? (string) $emp['zkteco_uid'] : 'APP-' . ($emp['unit_id'] ?? 0) . '-' . ($emp['id'] ?? 0));
            if (! empty($emp['zkteco_uid'])) {
                $uidToEffective[(string) $emp['zkteco_uid']][] = $effUid;
            }
            if (! empty($emp['unit_id']) && ! empty($emp['id'])) {
                $appUid = 'APP-' . $emp['unit_id'] . '-' . $emp['id'];
                $uidToEffective[$appUid][] = $effUid;
                $targetToEffective[$emp['unit_id'] . '_' . $emp['id']] = $effUid;
            }
        }

        $grouped = [];
        foreach ($rawLogs as $log) {
            $dateStr = Carbon::parse($log->timestamp)->format('Y-m-d');
            $targets = [];

            if (! empty($log->uid) && isset($uidToEffective[(string) $log->uid])) {
                $targets = array_merge($targets, $uidToEffective[(string) $log->uid]);
            }
            if ($log->school_unit_id && $log->employee_id) {
                $tk = $log->school_unit_id . '_' . $log->employee_id;
                if (isset($targetToEffective[$tk])) {
                    $targets[] = $targetToEffective[$tk];
                }
            }

            foreach (array_unique($targets) as $effUid) {
                $key = $effUid . '_' . $dateStr;
                if (! isset($grouped[$key])) {
                    $grouped[$key] = collect();
                }
                $grouped[$key]->push($log);
            }
        }

        return collect($grouped);
    }
}
