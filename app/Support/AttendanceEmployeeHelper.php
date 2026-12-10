<?php

namespace App\Support;

use App\Models\AttendanceLog;
use App\Models\EmployeeMutation;
use App\Models\EmployeeWorkingShift;
use App\Models\LeaveRequest;
use App\Models\SchoolUnit;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AttendanceEmployeeHelper
{
    /**
     * Normalize EmployeeMutation::mutation_date to YYYY-MM-DD in app timezone.
     */
    protected static function normalizeMutationDate($mutationDate): string
    {
        return $mutationDate instanceof Carbon
            ? $mutationDate->copy()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d')
            : substr((string) $mutationDate, 0, 10);
    }

    /**
     * Resolve historical unit/employee identities from employee_mutations for mid-cutoff continuity.
     */
    public static function resolveMutationLineage(Collection $employees): array
    {
        $mutationsByTarget = EmployeeMutation::orderByDesc('mutation_date')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn ($m) => $m->to_school_unit_id . '_' . $m->to_employee_id);

        $allEmpIds = [];
        $allUnitIds = [];
        $ancestorTargets = [];
        $targetMinStart = [];

        foreach ($employees as $emp) {
            $curUnit = (int) ($emp['unit_id'] ?? 0);
            $curEmp = (int) ($emp['id'] ?? 0);
            if (! $curUnit || ! $curEmp) {
                continue;
            }

            $targetKey = $curUnit . '_' . $curEmp;
            $effUid = $emp['effective_uid'] ?? (! empty($emp['zkteco_uid']) ? (string) $emp['zkteco_uid'] : 'APP-' . $curUnit . '-' . $curEmp);
            $allEmpIds[] = $curEmp;
            $allUnitIds[] = $curUnit;

            if ($mutationsByTarget->has($targetKey)) {
                $latestIncoming = $mutationsByTarget->get($targetKey)->first();
                if ($latestIncoming && $latestIncoming->mutation_date) {
                    $targetMinStart[$targetKey] = self::normalizeMutationDate($latestIncoming->mutation_date);
                }
            }

            $walkUnit = $curUnit;
            $walkEmp = $curEmp;
            $capMaxDate = null;
            $visited = [$targetKey => true];

            while ($mutationsByTarget->has($walkUnit . '_' . $walkEmp)) {
                $mut = $mutationsByTarget->get($walkUnit . '_' . $walkEmp)->first();
                if (! $mut) {
                    break;
                }

                $srcUnit = (int) $mut->from_school_unit_id;
                $srcEmp = (int) $mut->from_employee_id;
                $srcKey = $srcUnit . '_' . $srcEmp;
                if (isset($visited[$srcKey])) {
                    break;
                }
                $visited[$srcKey] = true;

                $mutDate = self::normalizeMutationDate($mut->mutation_date);
                $prevDay = Carbon::parse($mutDate, config('app.timezone', 'Asia/Jakarta'))->subDay()->toDateString();
                $effectiveMax = $capMaxDate ? min($capMaxDate, $prevDay) : $prevDay;
                $capMaxDate = $effectiveMax;

                $srcMinStart = null;
                if ($mutationsByTarget->has($srcKey)) {
                    $srcIncoming = $mutationsByTarget->get($srcKey)->first();
                    if ($srcIncoming && $srcIncoming->mutation_date) {
                        $srcMinStart = self::normalizeMutationDate($srcIncoming->mutation_date);
                    }
                }

                $allEmpIds[] = $srcEmp;
                $allUnitIds[] = $srcUnit;
                $ancestorTargets[$srcKey][] = [
                    'target_key' => $targetKey,
                    'target_uid' => $effUid,
                    'source_unit_id' => $srcUnit,
                    'source_emp_id' => $srcEmp,
                    'min_start_date' => $srcMinStart,
                    'max_end_date' => $effectiveMax,
                ];

                $walkUnit = $srcUnit;
                $walkEmp = $srcEmp;
            }
        }

        return [
            'allEmpIds' => array_values(array_unique($allEmpIds)),
            'allUnitIds' => array_values(array_unique($allUnitIds)),
            'ancestorTargets' => $ancestorTargets,
            'targetMinStart' => $targetMinStart,
        ];
    }

    /**
     * Prepare employee collection:
     * - Deduplicate linked unit employees when no unit filter is applied.
     * - Remap linked employees' unit_id, id, and unit_name to their home unit so badges, shifts, leaves, payslips, and bonuses match cleanly.
     * - Assign fallback 'effective_uid' ('APP-{unit}-{emp}') when zkteco_uid is absent.
     */
    public static function prepareCollection(Collection $employees, $unitFilter = null): Collection
    {
        if (empty($unitFilter)) {
            $employees = $employees->filter(fn ($emp) => empty($emp['is_linked_unit_employee']));
        }

        $unitNamesById = [];

        return $employees->map(function ($emp) use (&$unitNamesById) {
            if (! empty($emp['is_linked_unit_employee']) && ! empty($emp['linked_school_unit_id']) && ! empty($emp['linked_employee_id'])) {
                $emp['pimpinan_unit_id'] = $emp['unit_id'] ?? null;
                $emp['pimpinan_employee_id'] = $emp['id'] ?? null;
                $emp['pimpinan_unit_name'] = $emp['unit_name'] ?? null;
                $emp['unit_id'] = (int) $emp['linked_school_unit_id'];
                $emp['id'] = (int) $emp['linked_employee_id'];

                $originUnitName = $emp['linked_unit_name'] ?? null;
                if (empty($originUnitName)) {
                    $originUnitId = $emp['unit_id'];
                    if (! array_key_exists($originUnitId, $unitNamesById)) {
                        $unitNamesById[$originUnitId] = SchoolUnit::whereKey($originUnitId)->value('name');
                    }
                    $originUnitName = $unitNamesById[$originUnitId];
                }

                if (! empty($originUnitName)) {
                    $emp['unit_name'] = $originUnitName;
                    if (is_array($emp['unit'] ?? null)) {
                        $emp['unit']['name'] = $originUnitName;
                    } elseif (isset($emp['unit']) && is_string($emp['unit'])) {
                        $emp['unit'] = strtolower((string) $originUnitName);
                    }
                }
            }

            $emp['effective_uid'] = ! empty($emp['zkteco_uid'])
                ? (string) $emp['zkteco_uid']
                : 'APP-' . ($emp['unit_id'] ?? 0) . '-' . ($emp['id'] ?? 0);

            return $emp;
        })->values();
    }

    /**
     * Map mutated-out origin records ("{from_school_unit_id}_{from_employee_id}") to TMT mutation_date ("Y-m-d").
     */
    public static function resolveMutationOutCutoffs(): array
    {
        $map = [];
        foreach (EmployeeMutation::orderBy('mutation_date')->get(['from_school_unit_id', 'from_employee_id', 'mutation_date']) as $m) {
            $key = $m->from_school_unit_id . '_' . $m->from_employee_id;
            $dateStr = $m->mutation_date instanceof Carbon
                ? $m->mutation_date->copy()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d')
                : substr((string) $m->mutation_date, 0, 10);
            if (! isset($map[$key]) || $dateStr < $map[$key]) {
                $map[$key] = $dateStr;
            }
        }

        return $map;
    }

    /**
     * Exclude mutated-out origin employees and Inactive employees from reports so attendance and
     * bonus histories appear solely under their active post-mutation unit without duplicate rows.
     */
    public static function filterAndAnnotateForPeriod(Collection $employees, string $periodStartDate): Collection
    {
        $mutatedOutCutoffs = self::resolveMutationOutCutoffs();

        return $employees->map(function ($emp) use ($mutatedOutCutoffs) {
            $unitId = (int) ($emp['unit_id'] ?? 0);
            $empId = (int) ($emp['id'] ?? 0);
            $key = $unitId . '_' . $empId;

            if ($unitId && $empId && isset($mutatedOutCutoffs[$key])) {
                return null;
            }

            $status = strtolower(trim((string) ($emp['status'] ?? '')));
            if (in_array($status, ['inactive', 'nonaktif', '0', 'false'], true)) {
                return null;
            }

            return $emp;
        })->filter()->values();
    }

    /**
     * Query all AttendanceLogs matching candidate ZKTeco UIDs OR App (school_unit_id, employee_id), including mutation ancestors.
     */
    public static function queryLogsForEmployees(Collection $employees, string $startDatetime, string $endDatetime): Collection
    {
        $lineage = self::resolveMutationLineage($employees);
        $allUids = [];
        $unitIds = $lineage['allUnitIds'];
        $empIds = $lineage['allEmpIds'];

        foreach ($employees as $emp) {
            $uId = (int) ($emp['unit_id'] ?? 0);
            $eId = (int) ($emp['id'] ?? 0);
            if (! empty($emp['zkteco_uid'])) {
                $allUids[] = (string) $emp['zkteco_uid'];
            }
            if ($uId && $eId) {
                $allUids[] = 'APP-' . $uId . '-' . $eId;
            }
        }

        foreach ($lineage['ancestorTargets'] as $ancList) {
            foreach ($ancList as $anc) {
                $allUids[] = 'APP-' . $anc['source_unit_id'] . '-' . $anc['source_emp_id'];
            }
        }

        $allUids = array_values(array_unique($allUids));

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
        $lineage = self::resolveMutationLineage($employees);
        $rawLogs = self::queryLogsForEmployees($employees, $startDatetime, $endDatetime);

        $uidToEffective = [];
        $targetToEffective = [];
        $ancestorAppMap = [];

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

        foreach ($lineage['ancestorTargets'] as $srcKey => $ancList) {
            foreach ($ancList as $anc) {
                $appUid = 'APP-' . $srcKey;
                $ancestorAppMap[$appUid][] = $anc;
                $ancestorAppMap[$srcKey][] = $anc;
            }
        }

        $attendanceLogs = [];
        foreach ($rawLogs as $log) {
            $tsStr = $log->timestamp instanceof Carbon ? $log->timestamp->format('Y-m-d H:i:s') : (string) $log->timestamp;
            $dateOnly = substr($tsStr, 0, 10);
            $targets = [];

            if (! empty($log->uid) && isset($uidToEffective[(string) $log->uid])) {
                $targets = array_merge($targets, $uidToEffective[(string) $log->uid]);
            }
            if ($log->school_unit_id && $log->employee_id) {
                $tk = $log->school_unit_id . '_' . $log->employee_id;
                if (isset($targetToEffective[$tk])) {
                    $targets[] = $targetToEffective[$tk];
                }
                if (isset($ancestorAppMap[$tk])) {
                    foreach ($ancestorAppMap[$tk] as $anc) {
                        if ($dateOnly <= $anc['max_end_date']) {
                            $targets[] = $anc['target_uid'];
                        }
                    }
                }
            }
            if (! empty($log->uid) && isset($ancestorAppMap[(string) $log->uid])) {
                foreach ($ancestorAppMap[(string) $log->uid] as $anc) {
                    if ($dateOnly <= $anc['max_end_date']) {
                        $targets[] = $anc['target_uid'];
                    }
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
        $lineage = self::resolveMutationLineage($employees);
        $rawLogs = self::queryLogsForEmployees($employees, $startDatetime, $endDatetime);

        $uidToEffective = [];
        $targetToEffective = [];
        $ancestorAppMap = [];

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

        foreach ($lineage['ancestorTargets'] as $srcKey => $ancList) {
            foreach ($ancList as $anc) {
                $ancestorAppMap['APP-' . $srcKey][] = $anc;
                $ancestorAppMap[$srcKey][] = $anc;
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
                if (isset($ancestorAppMap[$tk])) {
                    foreach ($ancestorAppMap[$tk] as $anc) {
                        if ($dateStr <= $anc['max_end_date']) {
                            $targets[] = $anc['target_uid'];
                        }
                    }
                }
            }
            if (! empty($log->uid) && isset($ancestorAppMap[(string) $log->uid])) {
                foreach ($ancestorAppMap[(string) $log->uid] as $anc) {
                    if ($dateStr <= $anc['max_end_date']) {
                        $targets[] = $anc['target_uid'];
                    }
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

    /**
     * Load EmployeeWorkingShift records grouped by "{unit_id}_{employee_id}",
     * bridging pre-mutation shifts from prior units up to H-1 of mutation_date.
     */
    public static function loadShiftsGrouped(Collection $employees, string $startDate, string $endDate): Collection
    {
        $lineage = self::resolveMutationLineage($employees);
        if (empty($lineage['allEmpIds'])) {
            return collect();
        }

        $shiftsData = EmployeeWorkingShift::with(['workingShift.details'])
            ->whereIn('employee_id', $lineage['allEmpIds'])
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where('start_date', '<=', $endDate)
                    ->where(function ($q) use ($startDate) {
                        $q->whereNull('end_date')
                            ->orWhere('end_date', '>=', $startDate);
                    });
            })
            ->get();

        $grouped = [];
        foreach ($shiftsData as $assignment) {
            $rawKey = $assignment->school_unit_id . '_' . $assignment->employee_id;
            $sStart = $assignment->start_date instanceof Carbon ? $assignment->start_date->format('Y-m-d') : substr((string) $assignment->start_date, 0, 10);
            $sEnd = $assignment->end_date ? ($assignment->end_date instanceof Carbon ? $assignment->end_date->format('Y-m-d') : substr((string) $assignment->end_date, 0, 10)) : null;

            $assignment->formatted_start = $sStart;
            $assignment->formatted_end = $sEnd;
            $grouped[$rawKey][] = $assignment;

            if (isset($lineage['ancestorTargets'][$rawKey])) {
                foreach ($lineage['ancestorTargets'][$rawKey] as $anc) {
                    $cappedEnd = $sEnd ? min($sEnd, $anc['max_end_date']) : $anc['max_end_date'];
                    if ($sStart > $cappedEnd || $cappedEnd < $startDate) {
                        continue;
                    }

                    $cloned = clone $assignment;
                    $cloned->end_date = Carbon::parse($cappedEnd);
                    $cloned->formatted_start = $sStart;
                    $cloned->formatted_end = $cappedEnd;
                    $grouped[$anc['target_key']][] = $cloned;
                }
            }
        }

        return collect($grouped)->map(function ($items) {
            return collect($items)->sort(function ($a, $b) {
                $scoreA = ($a->roster_name !== null && $a->roster_name !== '') ? 3 : ($a->end_date !== null ? 2 : 1);
                $scoreB = ($b->roster_name !== null && $b->roster_name !== '') ? 3 : ($b->end_date !== null ? 2 : 1);
                if ($scoreA !== $scoreB) {
                    return $scoreB <=> $scoreA;
                }
                if ($a->formatted_start !== $b->formatted_start) {
                    return strcmp($b->formatted_start, $a->formatted_start);
                }

                return $b->id <=> $a->id;
            })->values();
        });
    }

    /**
     * Load LeaveRequest records grouped by "{unit_id}_{employee_id}",
     * bridging pre-mutation leaves from prior units up to H-1 of mutation_date.
     */
    public static function loadLeavesGrouped(Collection $employees, string $startDate, string $endDate, array $statuses = ['Approved']): Collection
    {
        $lineage = self::resolveMutationLineage($employees);
        if (empty($lineage['allEmpIds'])) {
            return collect();
        }

        $leavesData = LeaveRequest::whereIn('employee_id', $lineage['allEmpIds'])
            ->when(! empty($statuses), fn ($q) => $q->whereIn('status', $statuses))
            ->where(function ($query) use ($startDate, $endDate) {
                $query->where('start_date', '<=', $endDate)
                    ->where('end_date', '>=', $startDate);
            })
            ->get();

        $grouped = [];
        foreach ($leavesData as $leave) {
            $rawKey = ($leave->school_unit_id ?: '') . '_' . $leave->employee_id;
            $lStart = $leave->start_date instanceof Carbon ? $leave->start_date->format('Y-m-d') : substr((string) $leave->start_date, 0, 10);
            $lEnd = $leave->end_date instanceof Carbon ? $leave->end_date->format('Y-m-d') : substr((string) $leave->end_date, 0, 10);

            $leave->formatted_start = $lStart;
            $leave->formatted_end = $lEnd;
            $grouped[$rawKey][] = $leave;

            if (isset($lineage['ancestorTargets'][$rawKey])) {
                foreach ($lineage['ancestorTargets'][$rawKey] as $anc) {
                    $cappedEnd = min($lEnd, $anc['max_end_date']);
                    if ($lStart > $cappedEnd || $cappedEnd < $startDate) {
                        continue;
                    }

                    $cloned = clone $leave;
                    $cloned->end_date = Carbon::parse($cappedEnd);
                    $cloned->formatted_start = $lStart;
                    $cloned->formatted_end = $cappedEnd;
                    $grouped[$anc['target_key']][] = $cloned;
                }
            }
        }

        $statusOrder = ['Approved' => 1, 'Pending' => 2, 'Rejected' => 3];

        return collect($grouped)->map(function ($items) use ($statusOrder) {
            return collect($items)->sort(function ($a, $b) use ($statusOrder) {
                $orderA = $statusOrder[$a->status] ?? 4;
                $orderB = $statusOrder[$b->status] ?? 4;
                if ($orderA !== $orderB) {
                    return $orderA <=> $orderB;
                }

                return $b->id <=> $a->id;
            })->values();
        });
    }

    /**
     * Tentukan apakah pegawai dikecualikan dari ambang keterlambatan merah tetap (07:25).
     */
    public static function isShiftExemptEmployee(array $emp, bool $isShiftWorker = false): bool
    {
        if ($isShiftWorker) {
            return true;
        }

        $empPosition = strtolower($emp['position'] ?? $emp['subject_position'] ?? '');

        return str_contains($empPosition, 'keamanan')
            || str_contains($empPosition, 'satpam')
            || str_contains($empPosition, 'security')
            || str_contains($empPosition, 'mart')
            || str_contains($empPosition, 'toko')
            || str_contains($empPosition, 'salehmart');
    }

    /**
     * Evaluasi seragam status keterlambatan, pulang awal, dan warna tampilan masuk/pulang.
     */
    public static function evaluateDailyTimings(
        string $dateStr,
        ?string $checkIn,
        ?string $checkOut,
        ?string $shiftStart,
        ?string $shiftEnd,
        bool $isPicket = false,
        bool $isShiftExempt = false,
        bool $isForgiven = false
    ): array {
        $inTime = ($checkIn && preg_match('/^\d{2}:\d{2}/', trim($checkIn))) ? substr(trim($checkIn), 0, 5) : null;
        $outTime = ($checkOut && preg_match('/^\d{2}:\d{2}/', trim($checkOut))) ? substr(trim($checkOut), 0, 5) : null;
        $startTime = ($shiftStart && preg_match('/^\d{2}:\d{2}/', trim($shiftStart))) ? substr(trim($shiftStart), 0, 5) : null;
        $endTime = ($shiftEnd && preg_match('/^\d{2}:\d{2}/', trim($shiftEnd))) ? substr(trim($shiftEnd), 0, 5) : null;

        $isLate = false;
        $isRedLate = false;
        $lateMinutes = 0;
        $earlyMinutes = 0;
        $isEarlyCheckout = false;
        $earlyCheckoutMinutes = 0;

        if ($inTime && ! $isForgiven && $startTime) {
            $expectedInTs = strtotime($dateStr . ' ' . $startTime . ':00');
            $actualInTs = strtotime($dateStr . ' ' . $inTime . ':00');

            if ($endTime && $startTime > $endTime && $actualInTs < ($expectedInTs - 43200)) {
                $actualInTs += 86400;
            }

            if ($actualInTs > $expectedInTs) {
                $isLate = true;
                $lateMinutes = intdiv($actualInTs - $expectedInTs, 60);

                $redLateThresholdTs = $isPicket
                    ? ($expectedInTs + 1500)
                    : strtotime($dateStr . ' 07:25:00');

                if (! $isShiftExempt && $actualInTs > $redLateThresholdTs) {
                    $isRedLate = true;
                }
            } else {
                $earlyMinutes = intdiv($expectedInTs - $actualInTs, 60);
            }
        }

        if ($outTime && ! $isForgiven && $endTime) {
            $expectedOutTs = strtotime($dateStr . ' ' . $endTime . ':00');
            $actualOutTs = strtotime($dateStr . ' ' . $outTime . ':00');

            if ($startTime && $startTime > $endTime) {
                $expectedOutTs += 86400;
                if ($outTime < $startTime) {
                    $actualOutTs += 86400;
                }
            }

            if ($actualOutTs < $expectedOutTs) {
                $isEarlyCheckout = true;
                $earlyCheckoutMinutes = intdiv($expectedOutTs - $actualOutTs, 60);
            }
        }

        $checkInColor = ! $inTime
            ? 'slate'
            : ($isRedLate ? 'rose' : ($isLate ? 'orange' : 'emerald'));

        $checkOutColor = $isEarlyCheckout ? 'rose' : 'slate';

        return [
            'is_late' => $isLate,
            'is_red_late' => $isRedLate,
            'late_minutes' => $lateMinutes,
            'early_minutes' => $earlyMinutes,
            'is_early_checkout' => $isEarlyCheckout,
            'early_checkout_minutes' => $earlyCheckoutMinutes,
            'check_in_color' => $checkInColor,
            'check_out_color' => $checkOutColor,
        ];
    }

    /**
     * Hitung nominal uang kehadiran dan tier level secara seragam di seluruh laporan & API.
     * - Reward Libur / Dinas / Cuti berbonus -> tier tertinggi.
     * - Tap pulang tanpa tap masuk -> tier terendah (nominal > 0) karena tetap tercatat hadir.
     * - Ada tap masuk (dengan atau tanpa tap pulang) -> evaluasi early_arrival / late_tolerance.
     *
     * @return array{bonus_nominal: int, tier_level: int|string|null}
     */
    public static function resolveDailyBonus(
        ?\App\Models\BonusSchema $schema,
        ?string $checkInLog,
        ?string $checkOutLog,
        int $lateMinutes,
        int $earlyMinutes,
        bool $getsBestTierFallback = false
    ): array {
        if (! $schema || ! $schema->tiers || $schema->tiers->isEmpty()) {
            return ['bonus_nominal' => 0, 'tier_level' => null];
        }

        static $tierCache = [];
        $schemaId = $schema->id;
        if (! isset($tierCache[$schemaId])) {
            $desc = [];
            foreach ($schema->tiers as $t) {
                $desc[] = $t;
            }
            usort($desc, fn ($a, $b) => (float) $b->nominal <=> (float) $a->nominal);

            $lowestPositive = null;
            $lowestAny = null;
            $baseEarlyZero = null;
            foreach ($desc as $t) {
                $nom = (float) $t->nominal;
                if ($lowestAny === null || $nom < (float) $lowestAny->nominal || ($nom === (float) $lowestAny->nominal && (int) $t->tier_level > (int) $lowestAny->tier_level)) {
                    $lowestAny = $t;
                }
                if ($nom > 0 && ($lowestPositive === null || $nom < (float) $lowestPositive->nominal || ($nom === (float) $lowestPositive->nominal && (int) $t->tier_level > (int) $lowestPositive->tier_level))) {
                    $lowestPositive = $t;
                }
                if ($baseEarlyZero === null && ($t->min_early_minutes ?? 0) == 0) {
                    $baseEarlyZero = $t;
                }
            }
            $tierCache[$schemaId] = [
                'desc' => $desc,
                'best' => $desc[0] ?? null,
                'lowest' => $lowestPositive ?: $lowestAny,
                'base_early' => $baseEarlyZero,
            ];
        }
        $cached = $tierCache[$schemaId];

        if ($getsBestTierFallback) {
            $bestTier = $cached['best'];
            return [
                'bonus_nominal' => $bestTier ? (int) $bestTier->nominal : 0,
                'tier_level' => $bestTier?->tier_level,
            ];
        }

        if (empty($checkInLog)) {
            if (empty($checkOutLog)) {
                return ['bonus_nominal' => 0, 'tier_level' => null];
            }

            $lowestTier = $cached['lowest'];
            return [
                'bonus_nominal' => $lowestTier ? (int) $lowestTier->nominal : 0,
                'tier_level' => $lowestTier?->tier_level,
            ];
        }

        $schemaMode = $schema->calculation_mode ?? 'early_arrival';
        if ($schemaMode === 'early_arrival') {
            if ($lateMinutes > 0) {
                $baseTier = $cached['base_early'];
                if ($baseTier && $baseTier->nominal > 0) {
                    return [
                        'bonus_nominal' => (int) $baseTier->nominal,
                        'tier_level' => $baseTier->tier_level,
                    ];
                }
                return ['bonus_nominal' => 0, 'tier_level' => null];
            }

            foreach ($cached['desc'] as $tier) {
                if (($tier->min_early_minutes ?? 0) <= $earlyMinutes) {
                    return [
                        'bonus_nominal' => (int) $tier->nominal,
                        'tier_level' => $tier->tier_level,
                    ];
                }
            }
            return ['bonus_nominal' => 0, 'tier_level' => null];
        }

        foreach ($cached['desc'] as $tier) {
            if ($lateMinutes <= $tier->max_late_minutes) {
                return [
                    'bonus_nominal' => (int) $tier->nominal,
                    'tier_level' => $tier->tier_level,
                ];
            }
        }
        return ['bonus_nominal' => 0, 'tier_level' => null];
    }

    /**
     * Index picket schedules & approved swaps across units respecting TMT mutation_date:
     * - Destination unit picket duties cannot apply before the employee's TMT mutation_date.
     * - Pre-mutation picket duties from origin units are bridged up to H-1 of mutation_date.
     */
    public static function indexPicketDataForEmployees(Collection $employees, array $rawPicketData): array
    {
        $lineage = self::resolveMutationLineage($employees);
        $targetMinStart = $lineage['targetMinStart'] ?? [];
        $ancestorTargets = $lineage['ancestorTargets'] ?? [];

        $schedulesMap = [];
        foreach ($rawPicketData['schedules'] ?? [] as $ps) {
            $rawUnit = (int) ($ps['school_unit_id'] ?? 0);
            $rawEmp = (int) ($ps['employee_id'] ?? 0);
            $dow = (string) ($ps['day_of_week'] ?? '');
            if (! $rawUnit || ! $rawEmp || $dow === '') {
                continue;
            }

            $rawKey = $rawUnit . '_' . $rawEmp;
            $origStart = ! empty($ps['start_date']) ? substr((string) $ps['start_date'], 0, 10) : null;
            $origEnd = ! empty($ps['end_date']) ? substr((string) $ps['end_date'], 0, 10) : null;

            $directStart = $origStart;
            if (isset($targetMinStart[$rawKey])) {
                $directStart = $directStart ? max($directStart, $targetMinStart[$rawKey]) : $targetMinStart[$rawKey];
            }

            if (! $directStart || ! $origEnd || $directStart <= $origEnd) {
                $directEntry = $ps;
                $directEntry['start_date'] = $directStart;
                $directEntry['end_date'] = $origEnd;
                $directEntry['_picket_unit_id'] = $rawUnit;
                $schedulesMap[$rawKey . '_' . $dow][] = $directEntry;
            }

            if (isset($ancestorTargets[$rawKey])) {
                foreach ($ancestorTargets[$rawKey] as $anc) {
                    $bridgedStart = $origStart;
                    if (! empty($anc['min_start_date'])) {
                        $bridgedStart = $bridgedStart ? max($bridgedStart, $anc['min_start_date']) : $anc['min_start_date'];
                    }
                    $bridgedEnd = $origEnd ? min($origEnd, $anc['max_end_date']) : $anc['max_end_date'];

                    if ($bridgedStart && $bridgedStart > $bridgedEnd) {
                        continue;
                    }

                    $cloned = $ps;
                    $cloned['start_date'] = $bridgedStart;
                    $cloned['end_date'] = $bridgedEnd;
                    $cloned['_picket_unit_id'] = $rawUnit;
                    $schedulesMap[$anc['target_key'] . '_' . $dow][] = $cloned;
                }
            }
        }

        $swapOverrides = [];
        $recordSwap = function (string $empKey, string $dateStr, array $override) use (&$swapOverrides, $targetMinStart, $ancestorTargets) {
            if (! isset($targetMinStart[$empKey]) || $dateStr >= $targetMinStart[$empKey]) {
                $swapOverrides[$empKey . '_' . $dateStr] = $override;
            }

            if (isset($ancestorTargets[$empKey])) {
                foreach ($ancestorTargets[$empKey] as $anc) {
                    if ($dateStr > $anc['max_end_date']) {
                        continue;
                    }
                    if (! empty($anc['min_start_date']) && $dateStr < $anc['min_start_date']) {
                        continue;
                    }
                    $swapOverrides[$anc['target_key'] . '_' . $dateStr] = $override;
                }
            }
        };

        foreach ($rawPicketData['swaps'] ?? [] as $sw) {
            $swUnit = (int) ($sw['school_unit_id'] ?? 0);
            if (! $swUnit) {
                continue;
            }

            $reqId = $sw['requester_id'] ?? null;
            $targetId = $sw['target_employee_id'] ?? null;
            $reqDate = ! empty($sw['requested_date']) ? substr((string) $sw['requested_date'], 0, 10) : null;
            $targetDate = ! empty($sw['target_date']) ? substr((string) $sw['target_date'], 0, 10) : null;

            $assignedPayload = [
                'action' => 'assigned',
                'start_time' => '06:30:00',
                'picket_area_name' => 'Tukar Piket',
                '_picket_unit_id' => $swUnit,
            ];
            $releasedPayload = [
                'action' => 'released',
                '_picket_unit_id' => $swUnit,
            ];

            if ($reqDate) {
                if ($reqId) {
                    $recordSwap($swUnit . '_' . $reqId, $reqDate, $releasedPayload);
                }
                if ($targetId) {
                    $recordSwap($swUnit . '_' . $targetId, $reqDate, $assignedPayload);
                }
            }

            if ($targetDate) {
                if ($targetId) {
                    $recordSwap($swUnit . '_' . $targetId, $targetDate, $releasedPayload);
                }
                if ($reqId) {
                    $recordSwap($swUnit . '_' . $reqId, $targetDate, $assignedPayload);
                }
            }
        }

        return [
            'schedulesMap' => $schedulesMap,
            'swapOverrides' => $swapOverrides,
        ];
    }

    /**
     * Resolve whether an employee has picket duty on a given date across routine schedules & swaps.
     *
     * @return array{is_picket: bool, picket_area_name: ?string, picket_start_time: string}
     */
    public static function resolvePicketForEmployeeDate(
        $unit,
        $empId,
        string $dateStr,
        int $dayOfWeek,
        array $picketData,
        array $unitPicketEffectiveDates,
        string $globalPicketEffectiveDate,
        ?string $mutatedOutDate = null
    ): array {
        $empty = [
            'is_picket' => false,
            'picket_area_name' => null,
            'picket_start_time' => '06:30:00',
        ];

        if (empty($unit) || empty($empId) || ($mutatedOutDate && $dateStr >= $mutatedOutDate)) {
            return $empty;
        }

        $empUnitKey = $unit . '_' . $empId;
        $swapKey = $empUnitKey . '_' . $dateStr;
        $swapOverrides = $picketData['swapOverrides'] ?? [];

        if (isset($swapOverrides[$swapKey])) {
            $ov = $swapOverrides[$swapKey];
            $effectiveUnit = $ov['_picket_unit_id'] ?? $unit;
            $unitEffectiveDate = $unitPicketEffectiveDates[$effectiveUnit] ?? $globalPicketEffectiveDate;

            if ($dateStr >= $unitEffectiveDate) {
                if (($ov['action'] ?? null) === 'assigned') {
                    return [
                        'is_picket' => true,
                        'picket_area_name' => $ov['picket_area_name'] ?? 'Tukar Piket',
                        'picket_start_time' => $ov['start_time'] ?? '06:30:00',
                    ];
                }

                if (($ov['action'] ?? null) === 'released') {
                    return $empty;
                }
            }
        }

        $routineKey = $empUnitKey . '_' . $dayOfWeek;
        $schedulesMap = $picketData['schedulesMap'] ?? [];
        if (isset($schedulesMap[$routineKey])) {
            $schedList = isset($schedulesMap[$routineKey]['day_of_week'])
                ? [$schedulesMap[$routineKey]]
                : $schedulesMap[$routineKey];

            foreach ($schedList as $sched) {
                $effectiveUnit = $sched['_picket_unit_id'] ?? $unit;
                $unitEffectiveDate = $unitPicketEffectiveDates[$effectiveUnit] ?? $globalPicketEffectiveDate;
                if ($dateStr < $unitEffectiveDate) {
                    continue;
                }

                $schedStart = ! empty($sched['start_date']) ? substr((string) $sched['start_date'], 0, 10) : null;
                $schedEnd = ! empty($sched['end_date']) ? substr((string) $sched['end_date'], 0, 10) : null;
                if ((! $schedStart || $dateStr >= $schedStart) && (! $schedEnd || $dateStr <= $schedEnd)) {
                    return [
                        'is_picket' => true,
                        'picket_area_name' => $sched['picket_area_name'] ?? 'Area Piket',
                        'picket_start_time' => $sched['start_time'] ?? '06:30:00',
                    ];
                }
            }
        }

        return $empty;
    }
}
