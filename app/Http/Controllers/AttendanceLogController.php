<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\BonusSchema;
use App\Models\SchoolUnit;
use App\Models\Setting;
use App\Models\ZktecoDevice;
use App\Services\SchoolUnitService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceLogController extends Controller
{
    protected SchoolUnitService $service;

    public function __construct(SchoolUnitService $service)
    {
        $this->service = $service;
    }

    public function sync()
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('zkteco:pull');
            $output = \Illuminate\Support\Facades\Artisan::output();
            
            if (str_contains(strtolower($output), 'error') || str_contains(strtolower($output), 'failed')) {
                return redirect()->route('attendance-logs.index')->with('error', 'Gagal menarik data dari mesin ZKTeco. Silakan cek koneksi mesin.');
            }
            
            return redirect()->route('attendance-logs.index')->with('success', 'Berhasil melakukan sinkronisasi dengan mesin ZKTeco!');
        } catch (\Exception $e) {
            return redirect()->route('attendance-logs.index')->with('error', 'Terjadi kesalahan saat sinkronisasi: ' . $e->getMessage());
        }
    }

    private function generateReportsData($startDate, $endDate, $search = null, $unitId = null, $position = null)
    {
        $rawEmployees = collect($this->service->getAllEmployees(true));

        if (!empty($unitId)) {
            $rawEmployees = $rawEmployees->filter(fn($e) => isset($e['unit_id']) && $e['unit_id'] == $unitId);
        }
        if (!empty($search)) {
            $rawEmployees = $rawEmployees->filter(function($e) use ($search) {
                return stripos($e['name'], $search) !== false 
                    || (isset($e['zkteco_uid']) && stripos((string)$e['zkteco_uid'], $search) !== false) 
                    || (isset($e['nuptk']) && stripos($e['nuptk'], $search) !== false);
            });
        }
        if (!empty($position)) {
            $rawEmployees = $rawEmployees->filter(function($e) use ($position) {
                $empPos = $e['position'] ?? $e['subject_position'] ?? '';
                return $empPos == $position;
            });
        }
        $employeesCollection = $rawEmployees->sort(function ($a, $b) {
            $unitCompare = strcmp($a['unit_name'] ?? '', $b['unit_name'] ?? '');
            if ($unitCompare !== 0) {
                return $unitCompare;
            }
            return strcmp($a['name'] ?? '', $b['name'] ?? '');
        });
        $employeesCollection = \App\Support\AttendanceEmployeeHelper::prepareCollection($employeesCollection, $unitId);

        return $this->generateReportsDataForCollection($startDate, $endDate, $employeesCollection);
    }

    private function generateReportsDataForCollection($startDate, $endDate, $employeesCollection)
    {
        $employeesCollection = \App\Support\AttendanceEmployeeHelper::prepareCollection(collect($employeesCollection), 'preserve');
        $uids = $employeesCollection->pluck('effective_uid')->filter()->toArray();
        $employeeIds = $employeesCollection->pluck('id')->filter()->toArray();

        $holidays = \App\Models\Holiday::all();
        $holidayAdjustments = \App\Models\HolidayAdjustment::all();
        $schoolUnitsList = \App\Models\SchoolUnit::all();
        $unitHolidays = [];
        $unitHolidays[''] = [];
        foreach ($holidays as $h) {
            if ($h->is_global) {
                $unitHolidays[''][$h->original_date->format('Y-m-d')] = true;
            }
        }
        foreach ($holidayAdjustments as $adj) {
            if (is_null($adj->school_unit_id)) {
                $origStr = $adj->original_date->format('Y-m-d');
                $adjStr = $adj->adjusted_date->format('Y-m-d');
                if (isset($unitHolidays[''][$origStr])) {
                    unset($unitHolidays[''][$origStr]);
                }
                $unitHolidays[''][$adjStr] = true;
            }
        }
        foreach ($schoolUnitsList as $unitModel) {
            $uId = $unitModel->id;
            $unitHolidays[$uId] = [];
            foreach ($holidays as $h) {
                if ($h->is_global) {
                    $unitHolidays[$uId][$h->original_date->format('Y-m-d')] = true;
                }
            }
            foreach ($holidayAdjustments as $adj) {
                if (is_null($adj->school_unit_id) || $adj->school_unit_id == $uId) {
                    $origStr = $adj->original_date->format('Y-m-d');
                    $adjStr = $adj->adjusted_date->format('Y-m-d');
                    if (isset($unitHolidays[$uId][$origStr])) {
                        unset($unitHolidays[$uId][$origStr]);
                    }
                    $unitHolidays[$uId][$adjStr] = true;
                }
            }
        }

        $leavesData = \App\Models\LeaveRequest::whereIn('employee_id', $employeeIds)
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate]);
            })->get();

        $leaves = [];
        foreach ($leavesData as $l) {
            $key = $l->school_unit_id . '_' . $l->employee_id;
            $leaves[$key][] = $l;
        }

        foreach ($leaves as $key => $empLeaves) {
            usort($leaves[$key], function($a, $b) {
                $statusOrder = ['Approved' => 1, 'Pending' => 2, 'Rejected' => 3];
                $orderA = $statusOrder[$a->status] ?? 4;
                $orderB = $statusOrder[$b->status] ?? 4;
                return $orderA <=> $orderB;
            });
        }

        $shiftsData = \App\Models\EmployeeWorkingShift::with('workingShift.details')
            ->whereIn('employee_id', $employeeIds)
            ->where(function($q) use ($startDate, $endDate) {
                $q->where('start_date', '<=', $endDate->format('Y-m-d'))
                  ->where(function($sq) use ($startDate) {
                      $sq->whereNull('end_date')
                         ->orWhere('end_date', '>=', $startDate->format('Y-m-d'));
                  });
            })->get();

        $assignedShifts = [];
        foreach ($shiftsData as $s) {
            $key = $s->school_unit_id . '_' . $s->employee_id;
            $assignedShifts[$key][] = $s;
        }
        foreach ($assignedShifts as $key => &$shifts) {
            usort($shifts, function($a, $b) {
                $scoreA = ($a->roster_name !== null && $a->roster_name !== '') ? 3 : ($a->end_date !== null ? 2 : 1);
                $scoreB = ($b->roster_name !== null && $b->roster_name !== '') ? 3 : ($b->end_date !== null ? 2 : 1);
                
                if ($scoreA !== $scoreB) {
                    return $scoreB <=> $scoreA; // Descending
                }
                
                $dateA = $a->start_date instanceof \Carbon\Carbon ? $a->start_date->format('Y-m-d') : substr($a->start_date, 0, 10);
                $dateB = $b->start_date instanceof \Carbon\Carbon ? $b->start_date->format('Y-m-d') : substr($b->start_date, 0, 10);
                if ($dateA !== $dateB) {
                    return strcmp($dateB, $dateA); // Descending
                }
                
                return $b->id <=> $a->id; // Descending
            });
        }

        // Pre-fetch Holiday Rewards
        $holidayRewards = \App\Models\HolidayReward::where('end_date', '>=', $startDate->format('Y-m-d'))
            ->where('start_date', '<=', $endDate->format('Y-m-d'))
            ->get();

        // Pre-fetch Picket Schedules & Swaps
        $startDateReq = $startDate->format('Y-m-d');
        $endDateReq = $endDate->format('Y-m-d');
        $picketData = $this->getPicketDataIndexed($startDateReq, $endDateReq);
        $picketSchedulesMap = $picketData['schedulesMap'];
        $picketSwapOverrides = $picketData['swapOverrides'];

        $cutoffDate = (int) Setting::get('payroll_cutoff_date', 25);
        $defaultPicketEffectiveDate = Carbon::parse('2026-10-01')->subMonth()->setDay($cutoffDate + 1)->format('Y-m-d');
        $globalPicketEffectiveDate = Setting::get('picket_bonus_effective_date', $defaultPicketEffectiveDate);

        $unitPicketEffectiveDates = [];
        foreach ($schoolUnitsList as $su) {
            $unitPicketEffectiveDates[$su->id] = Setting::get('picket_effective_date_' . $su->id, $globalPicketEffectiveDate);
        }

        // Pre-fetch Bonus Schemas
        $allBonusSchemas = BonusSchema::with('tiers')->get()->keyBy('id');
        $activeSchema = BonusSchema::with('tiers')
            ->where('is_active', true)
            ->where(function($q) {
                $q->where('calculation_mode', 'late_tolerance')
                  ->orWhereNull('calculation_mode');
            })
            ->first()
            ?: BonusSchema::with('tiers')->where('is_active', true)->first();

        $picketBonusSchemaId = Setting::get('picket_bonus_schema_id');
        $picketBonusSchema = $picketBonusSchemaId ? $allBonusSchemas->get($picketBonusSchemaId) : null;
        if (!$picketBonusSchema) {
            $picketBonusSchema = $allBonusSchemas->first(function($s) {
                return $s->is_active && ($s->calculation_mode === 'early_arrival' || str_contains(strtolower($s->name), 'piket'));
            });
        }

        // Fetch logs up to next day noon to catch night shift clock outs (machine + app)
        $attendanceLogs = \App\Support\AttendanceEmployeeHelper::mapTimestampArraysByEffectiveUid(
            $employeesCollection,
            $startDate->format('Y-m-d 00:00:00'),
            $endDate->copy()->addDay()->format('Y-m-d 12:00:00')
        );

        return $this->processAttendanceReport(
            $startDate,
            $endDate,
            $employeesCollection,
            $unitHolidays,
            $leaves,
            $assignedShifts,
            $attendanceLogs,
            $holidayRewards,
            $picketSchedulesMap,
            $picketSwapOverrides,
            $unitPicketEffectiveDates,
            $globalPicketEffectiveDate,
            $allBonusSchemas,
            $activeSchema,
            $picketBonusSchema
        );
    }

    private function processAttendanceReport(
        $startDate,
        $endDate,
        $employeesCollection,
        $unitHolidays,
        $leaves,
        $assignedShifts,
        $attendanceLogs,
        $holidayRewards = [],
        $picketSchedulesMap = [],
        $picketSwapOverrides = [],
        $unitPicketEffectiveDates = [],
        $globalPicketEffectiveDate = '2026-10-01',
        $allBonusSchemas = null,
        $activeSchema = null,
        $picketBonusSchema = null
    )
    {
        $reports = [];
        $lastDay = clone $endDate;

        foreach ($employeesCollection as $emp) {
            $uid = $emp['effective_uid'] ?? $emp['zkteco_uid'] ?? null;
            $empId = $emp['id'] ?? null;
            $unit = $emp['unit_id'] ?? null;

            if (!$uid || !$empId) continue;
            $userLogs = $attendanceLogs[(string)$uid] ?? [];

            $totalBonusNominal = 0;
            $dailyDetails = [];
            $currentDate = $startDate->copy();
            
            while ($currentDate <= $lastDay) {
                $dateStr = $currentDate->format('Y-m-d');
                $dayOfWeek = $currentDate->dayOfWeek; // 0 (Sun) to 6 (Sat)

                // Reset daily calculation variables
                $isLate = false;
                $isRedLate = false;
                $lateMinutes = 0;
                $earlyMinutes = 0;

                // Check Picket Duty for this employee on this date
                $isPicketToday = false;
                $picketAreaName = null;
                $picketStartTime = '06:30:00';

                // Picket integration takes effect starting from unit-specific effective date
                $unitEffectiveDate = $unitPicketEffectiveDates[$unit] ?? $globalPicketEffectiveDate;
                if ($dateStr >= $unitEffectiveDate) {
                    $swapKey = $unit . '_' . $empId . '_' . $dateStr;
                    if (isset($picketSwapOverrides[$swapKey])) {
                        if ($picketSwapOverrides[$swapKey]['action'] === 'assigned') {
                            $isPicketToday = true;
                            $picketAreaName = $picketSwapOverrides[$swapKey]['picket_area_name'] ?? 'Tukar Piket';
                            $picketStartTime = $picketSwapOverrides[$swapKey]['start_time'] ?? '06:30:00';
                        }
                    } else {
                        $routineKey = $unit . '_' . $empId . '_' . $dayOfWeek;
                        if (isset($picketSchedulesMap[$routineKey])) {
                            $sched = $picketSchedulesMap[$routineKey];
                            $schedStart = $sched['start_date'] ?? '2026-07-01';
                            $schedEnd = $sched['end_date'] ?? '2027-06-30';
                            if ($dateStr >= $schedStart && (!$schedEnd || $dateStr <= $schedEnd)) {
                                $isPicketToday = true;
                                $picketAreaName = $sched['picket_area_name'] ?? 'Area Piket';
                                $picketStartTime = $sched['start_time'] ?? '06:30:00';
                            }
                        }
                    }
                }

                // Check Reward Holiday for this employee on this date
                $isRewardHoliday = false;
                $rewardHolidayName = null;
                if (!empty($holidayRewards)) {
                    foreach ($holidayRewards as $hr) {
                        if ($hr->appliesToDate($dateStr) && $hr->appliesToEmployee($unit, $empId)) {
                            $isRewardHoliday = true;
                            $rewardHolidayName = $hr->name;
                            break;
                        }
                    }
                }

                // Resolve if they are a shift worker on this date
                $isShiftWorkerOnDate = false;
                $shiftKey = $unit . '_' . $empId;
                if (isset($assignedShifts[$shiftKey])) {
                    foreach ($assignedShifts[$shiftKey] as $assignment) {
                        $assignStartDate = substr($assignment->start_date, 0, 10);
                        $assignEndDate = $assignment->end_date ? substr($assignment->end_date, 0, 10) : null;
                        if ($dateStr >= $assignStartDate && (!$assignEndDate || $dateStr <= $assignEndDate)) {
                            if ($assignment->workingShift->is_shift) {
                                $isShiftWorkerOnDate = true;
                            }
                            break;
                        }
                    }
                }

                $empUnitKey = ($unit && isset($unitHolidays[$unit])) ? $unit : '';
                $isHoliday = ($unitHolidays[$empUnitKey][$dateStr] ?? false);
                if ($isHoliday && !$isShiftWorkerOnDate && !$isRewardHoliday && !$isPicketToday) {
                    $dailyDetails[$dateStr] = [
                        'status' => 'Libur',
                        'is_picket' => false,
                        'picket_area' => null,
                        'picket_start' => null,
                        'bonus_nominal' => 0,
                        'tier_level' => null,
                        'schema_name' => null,
                    ];
                    $currentDate->addDay();
                    continue;
                }

                $isOnLeave = false;
                $leaveCode = 'I';
                $originalType = 'Izin';
                $hasRequiresAttendanceLeave = false;
                $activeLeave = null;
                $leaveKey = $unit . '_' . $empId;
                if (isset($leaves[$leaveKey])) {
                    foreach ($leaves[$leaveKey] as $leave) {
                        $leaveStart = substr($leave->start_date, 0, 10);
                        $leaveEnd = substr($leave->end_date, 0, 10);
                        if ($dateStr >= $leaveStart && $dateStr <= $leaveEnd) {
                            $isOnLeave = true;
                            $leaveCode = $leave->status_code ?? 'I';
                            $originalType = $leave->type_name;
                            $hasRequiresAttendanceLeave = (bool) $leave->requires_attendance;
                            $activeLeave = $leave;
                            break;
                        }
                    }
                }
                $hasShiftToday = false;
                $isOffShift = false;
                $shiftStartTime = null;
                $shiftEndTime = null;
                $shiftName = null;
                $shiftKey = $unit . '_' . $empId;
                $activeAssignmentOnDate = null;
                
                $isShiftWorker = false;
                $checkInLog = null;
                $checkOutLog = null;

                if (isset($assignedShifts[$shiftKey])) {
                    foreach ($assignedShifts[$shiftKey] as $assignment) {
                        if ($assignment->workingShift->is_shift) {
                            $isShiftWorker = true;
                        }
                        
                        $assignStartDate = substr($assignment->start_date, 0, 10);
                        $assignEndDate = $assignment->end_date ? substr($assignment->end_date, 0, 10) : null;
                        if ($dateStr >= $assignStartDate && (!$assignEndDate || $dateStr <= $assignEndDate)) {
                            $activeAssignmentOnDate = $assignment;
                            $shiftName = $assignment->workingShift->name ?? null;
                            $detail = $assignment->workingShift->details->where('day_of_week', $dayOfWeek)->first();
                            if ($detail) {
                                if ($detail->is_off) {
                                    $isOffShift = true;
                                } else {
                                    $hasShiftToday = true;
                                    $shiftStartTime = $detail->start_time;
                                    $shiftEndTime = $detail->end_time;
                                }
                            }
                            break;
                        }
                    }
                }
                
                if ($isShiftWorker && !$hasShiftToday && !$isOffShift) {
                    $isOffShift = true;
                }

                // If teacher is on picket duty, baseline shift arrival time becomes picket start time (06:30:00)
                if ($isPicketToday) {
                    $hasShiftToday = true;
                    $isOffShift = false;
                    $shiftStartTime = $picketStartTime;
                    $shiftEndTime = $shiftEndTime ?: '15:00:00';
                    $shiftName = 'Piket: ' . ($picketAreaName ?: 'Area Piket');
                }

                if ($hasShiftToday) {
                    $isNightShift = $shiftStartTime > $shiftEndTime;
                    $expectedIn = \Carbon\Carbon::parse($dateStr . ' ' . $shiftStartTime);
                    $expectedOut = \Carbon\Carbon::parse($dateStr . ' ' . $shiftEndTime);
                    if ($isNightShift) {
                        $expectedOut->addDay();
                    }

                    $inStart = $expectedIn->copy()->subHours(6);
                    $inEnd = $expectedIn->copy()->addHours(6);
                    $outStart = $expectedOut->copy()->subHours(6);
                    $outEnd = $expectedOut->copy()->addHours(6);

                    $checkInLog = null;
                    $checkOutLog = null;

                    foreach ($userLogs as $tsStr) {
                        $ts = \Carbon\Carbon::parse($tsStr);
                        if ($ts->between($inStart, $inEnd)) {
                            if (!$checkInLog || $ts < \Carbon\Carbon::parse($checkInLog)) {
                                $checkInLog = $tsStr;
                            }
                        }
                        if ($ts->between($outStart, $outEnd)) {
                            if (!$checkOutLog || $ts > \Carbon\Carbon::parse($checkOutLog)) {
                                $checkOutLog = $tsStr;
                            }
                        }
                    }

                    if ($checkInLog || $checkOutLog) {
                        $isLate = false;
                        $isRedLate = false;
                        $lateMinutes = 0;
                        $earlyMinutes = 0;

                        if ($checkInLog) {
                            $empPosition = strtolower($emp['position'] ?? $emp['subject_position'] ?? '');
                            $isShiftExempt = $isShiftWorker 
                                || str_contains($empPosition, 'keamanan') 
                                || str_contains($empPosition, 'satpam') 
                                || str_contains($empPosition, 'security') 
                                || str_contains($empPosition, 'mart') 
                                || str_contains($empPosition, 'toko') 
                                || str_contains($empPosition, 'salehmart');

                            $checkInCarbon = \Carbon\Carbon::parse($checkInLog);

                            if ($checkInCarbon->second(0) > $expectedIn->second(0)) {
                                $isLate = true;
                                $lateMinutes = (int) abs($checkInCarbon->diffInMinutes($expectedIn));
                            } else {
                                $earlyMinutes = (int) abs($expectedIn->diffInMinutes($checkInCarbon));
                            }

                            // Only non-roster/non-shift staff who arrive after 07:25 (or 25 mins after picket start) get is_red_late
                            $redLateThreshold = $isPicketToday ? $expectedIn->copy()->addMinutes(25) : \Carbon\Carbon::parse($dateStr . ' 07:25:00');
                            if (!$isShiftExempt && $checkInCarbon->second(0) > $redLateThreshold->second(0)) {
                                $isRedLate = true;
                            }
                        }

                        if ($checkInLog && $checkOutLog && $checkInLog === $checkOutLog) {
                            $diffIn = abs(\Carbon\Carbon::parse($checkInLog)->diffInMinutes($expectedIn));
                            $diffOut = abs(\Carbon\Carbon::parse($checkOutLog)->diffInMinutes($expectedOut));
                            if ($diffIn < $diffOut) {
                                $checkOutLog = null;
                            } else {
                                $checkInLog = null;
                            }
                        }

                        if ($checkInLog && $checkOutLog && $checkInLog !== $checkOutLog) {
                            if (\Carbon\Carbon::parse($checkInLog)->diffInHours(\Carbon\Carbon::parse($checkOutLog)) < 2) {
                                $diffIn = abs(\Carbon\Carbon::parse($checkInLog)->diffInMinutes($expectedIn));
                                $diffOut = abs(\Carbon\Carbon::parse($checkOutLog)->diffInMinutes($expectedOut));
                                if ($diffIn < $diffOut) {
                                    $checkOutLog = null;
                                } else {
                                    $checkInLog = null;
                                }
                            }
                        }

                        $earlyCheckoutMinutes = 0;
                        if ($checkOutLog) {
                            $checkOutCarbon = \Carbon\Carbon::parse($checkOutLog);
                            if ($checkOutCarbon->second(0)->lessThan($expectedOut->copy()->second(0))) {
                                $earlyCheckoutMinutes = (int) $checkOutCarbon->diffInMinutes($expectedOut);
                            }
                        }

                        $dailyDetails[$dateStr] = [
                            'status' => 'Hadir',
                            'check_in' => $checkInLog ? substr($checkInLog, 11, 5) : null,
                            'check_out' => $checkOutLog ? substr($checkOutLog, 11, 5) : null,
                            'is_late' => $isLate,
                            'is_red_late' => $isRedLate,
                            'late_minutes' => $lateMinutes,
                            'early_minutes' => $earlyMinutes,
                            'is_early_checkout' => $earlyCheckoutMinutes > 0,
                            'early_checkout_minutes' => $earlyCheckoutMinutes,
                            'shift_name' => $shiftName ?? ($isShiftWorker ? 'Shift' : 'Reguler'),
                            'shift_start' => $shiftStartTime,
                            'shift_end' => $shiftEndTime,
                            'is_reward' => $isRewardHoliday,
                            'reward_name' => $rewardHolidayName,
                        ];
                    } else {
                        if ($isRewardHoliday) {
                            $dailyDetails[$dateStr] = [
                                'status' => 'Reward Libur',
                                'reward_name' => $rewardHolidayName,
                                'is_reward' => true,
                                'shift_name' => $shiftName ?? ($isShiftWorker ? 'Shift' : 'Reguler'),
                                'shift_start' => $shiftStartTime,
                                'shift_end' => $shiftEndTime,
                            ];
                        } else {
                            // Determine if it is actually Alfa or if the shift hasn't started yet
                            $now = \Carbon\Carbon::now('Asia/Jakarta');
                            $shiftStartDateTime = \Carbon\Carbon::parse($dateStr . ' ' . $shiftStartTime, 'Asia/Jakarta');
                            
                            if ($now->lessThan($shiftStartDateTime)) {
                                $dailyDetails[$dateStr] = [
                                    'status' => 'Pending',
                                    'shift_name' => $shiftName ?? ($isShiftWorker ? 'Shift' : 'Reguler'),
                                    'shift_start' => $shiftStartTime,
                                    'shift_end' => $shiftEndTime,
                                ];
                            } else {
                                $dailyDetails[$dateStr] = [
                                    'status' => 'Alfa',
                                    'shift_name' => $shiftName ?? ($isShiftWorker ? 'Shift' : 'Reguler'),
                                    'shift_start' => $shiftStartTime,
                                    'shift_end' => $shiftEndTime,
                                ];
                            }
                        }
                    }
                } elseif ($isRewardHoliday) {
                    $dailyDetails[$dateStr] = [
                        'status' => 'Reward Libur',
                        'reward_name' => $rewardHolidayName,
                        'is_reward' => true,
                        'shift_name' => $shiftName ?? ($isShiftWorker ? 'Shift' : 'Reguler'),
                        'shift_start' => $shiftStartTime,
                        'shift_end' => $shiftEndTime,
                    ];
                } elseif ($isOffShift) {
                    $dailyDetails[$dateStr] = [
                        'status' => 'Off',
                        'shift_name' => $shiftName ?? 'Shift Kerja',
                    ];
                } else {
                    if ($dayOfWeek == 0) { // Sunday
                        $dailyDetails[$dateStr] = [
                            'status' => 'Libur',
                            'shift_name' => 'Akhir Pekan',
                        ];
                    }
                }

                if ($isOnLeave && $activeLeave) {
                    // Opsi A: Jangan timpa status jika hari ini adalah hari libur terjadwal (Sunday tanpa shift atau off-shift)
                    $isRestDay = $isOffShift || ($dayOfWeek == 0 && !$hasShiftToday);

                    if (!$isRestDay && ($activeLeave->status === 'Approved' || $activeLeave->status === 'Pending')) {
                        $isKedinasanLeave = str_contains(strtolower($originalType), 'dinas') || str_contains(strtolower($originalType), 'kedinasan');
                        $isLateForLeave = false;
                        if (!$isKedinasanLeave && !empty($checkInLog)) {
                            $isLateForLeave = $isLate;
                        }

                        $dailyDetails[$dateStr] = [
                            'status' => 'Cuti/Izin',
                            'is_pending' => ($activeLeave->status === 'Pending'),
                            'leave_code' => $leaveCode,
                            'leave_type' => $originalType,
                            'check_in' => $checkInLog ? substr($checkInLog, 11, 5) : null,
                            'check_out' => $checkOutLog ? substr($checkOutLog, 11, 5) : null,
                            'is_late' => $isLateForLeave,
                            'is_red_late' => ($isLateForLeave && $isRedLate),
                            'late_minutes' => $isLateForLeave ? $lateMinutes : 0,
                            'early_minutes' => !empty($checkInLog) ? $earlyMinutes : 0,
                            'is_early_checkout' => !empty($checkOutLog) && $earlyCheckoutMinutes > 0,
                            'early_checkout_minutes' => !empty($checkOutLog) ? $earlyCheckoutMinutes : 0,
                            'shift_name' => $shiftName ?? ($isShiftWorker ? 'Shift' : 'Reguler'),
                            'shift_start' => $shiftStartTime,
                            'shift_end' => $shiftEndTime,
                        ];
                    } elseif ($activeLeave->status === 'Rejected') {
                        $dailyDetails[$dateStr]['rejected_leave'] = [
                            'leave_code' => $leaveCode,
                            'leave_type' => $originalType,
                        ];
                    }
                }

                // Resolve Active Bonus Schema
                $currentSchema = null;
                if ($isPicketToday && $picketBonusSchema) {
                    $currentSchema = $picketBonusSchema;
                } else {
                    if ($activeAssignmentOnDate && $activeAssignmentOnDate->bonus_schema_id && $allBonusSchemas) {
                        $currentSchema = $allBonusSchemas->get($activeAssignmentOnDate->bonus_schema_id);
                    }
                    if (!$currentSchema && !empty($emp['unit_name']) && $allBonusSchemas) {
                        $currentSchema = $allBonusSchemas->first(function($s) use ($emp) {
                            return strtolower(trim($s->name)) === strtolower(trim($emp['unit_name']))
                                || str_contains(strtolower($emp['unit_name']), strtolower($s->name))
                                || str_contains(strtolower($s->name), strtolower($emp['unit_name']));
                        });
                    }
                    if (!$currentSchema) {
                        $currentSchema = $activeSchema;
                    }
                }

                $dailyBonus = 0;
                $dailyTierLevel = null;
                $dailySchemaName = $currentSchema ? $currentSchema->name : null;

                $isKedinasan = false;
                if ($isOnLeave && $activeLeave) {
                    $ltLower = strtolower($originalType ?? '');
                    if (str_contains($ltLower, 'dinas') || str_contains($ltLower, 'kedinasan')) {
                        $isKedinasan = true;
                    }
                }
                $getsBonus = $activeLeave ? ($activeLeave->gets_presence_bonus || ($originalType === 'Dinas') || ($activeLeave->status_code === 'H')) : false;
                $isDinas = ($isOnLeave && $getsBonus && (!$hasRequiresAttendanceLeave || $isKedinasan));

                $isEligibleForBonus = (!empty($checkInLog) || !empty($checkOutLog)) || $isDinas || $isRewardHoliday;

                if ($isEligibleForBonus && $currentSchema && $currentSchema->tiers && $currentSchema->tiers->count() > 0) {
                    if ($isRewardHoliday || $isDinas || $isKedinasan) {
                        $bestTier = $currentSchema->tiers->sortByDesc('nominal')->first();
                        if ($bestTier) {
                            $dailyBonus = $bestTier->nominal;
                            $dailyTierLevel = $bestTier->tier_level;
                        }
                    } elseif (($currentSchema->calculation_mode ?? 'early_arrival') === 'early_arrival') {
                        if ($lateMinutes > 0) {
                            $baseTier = $currentSchema->tiers->first(function($t) {
                                return ($t->min_early_minutes ?? 0) == 0;
                            });
                            if ($baseTier && $baseTier->nominal > 0) {
                                $dailyBonus = $baseTier->nominal;
                                $dailyTierLevel = $baseTier->tier_level;
                            } else {
                                $dailyBonus = 0;
                                $dailyTierLevel = null;
                            }
                        } else {
                            $qualifyingTiers = $currentSchema->tiers->filter(function($tier) use ($earlyMinutes) {
                                return ($tier->min_early_minutes ?? 0) <= $earlyMinutes;
                            })->sortByDesc('nominal');

                            if ($qualifyingTiers->count() > 0) {
                                $bestTier = $qualifyingTiers->first();
                                $dailyBonus = $bestTier->nominal;
                                $dailyTierLevel = $bestTier->tier_level;
                            }
                        }
                    } else {
                        // late_tolerance
                        $qualifyingTiers = $currentSchema->tiers->filter(function($tier) use ($lateMinutes) {
                            return $lateMinutes <= $tier->max_late_minutes;
                        })->sortByDesc('nominal');

                        if ($qualifyingTiers->count() > 0) {
                            $bestTier = $qualifyingTiers->first();
                            $dailyBonus = $bestTier->nominal;
                            $dailyTierLevel = $bestTier->tier_level;
                        }
                    }
                }

                if (isset($dailyDetails[$dateStr])) {
                    $dailyDetails[$dateStr]['is_picket'] = $isPicketToday;
                    $dailyDetails[$dateStr]['picket_area'] = $picketAreaName;
                    $dailyDetails[$dateStr]['picket_start'] = $isPicketToday ? $picketStartTime : null;
                    $dailyDetails[$dateStr]['bonus_nominal'] = (int) $dailyBonus;
                    $dailyDetails[$dateStr]['tier_level'] = $dailyTierLevel;
                    $dailyDetails[$dateStr]['schema_name'] = $dailySchemaName;
                    $totalBonusNominal += (int) $dailyBonus;
                }

                $currentDate->addDay();
            }

            $reports[] = [
                'employee' => $emp,
                'daily_details' => $dailyDetails,
                'total_bonus_nominal' => $totalBonusNominal,
            ];
        }

        return $reports;
    }

    public function index(Request $request)
    {
        $cutoffDate = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
        $month = $request->query('month');
        if (empty($month)) {
            $today = now();
            $month = $today->day > $cutoffDate ? $today->copy()->startOfMonth()->addMonth()->format('Y-m') : $today->format('Y-m');
        }
        $monthCarbon = \Carbon\Carbon::parse($month . '-01');
        
        $endDate = $monthCarbon->copy()->setDay($cutoffDate)->endOfDay();
        $startDate = $monthCarbon->copy()->subMonth()->setDay($cutoffDate + 1)->startOfDay();

        $search = $request->query('search');
        $unitId = $request->query('unit_id');
        $position = $request->query('position');

        // Extract unique positions (jabatan) from raw employee data using the renamed service method, filtered by unit if specified
        $rawEmployeesForPos = $this->service->getAllEmployees(true);
        $filteredEmployeesForPos = collect($rawEmployeesForPos);
        if (!empty($unitId)) {
            $filteredEmployeesForPos = $filteredEmployeesForPos->filter(fn($e) => isset($e['unit_id']) && $e['unit_id'] == $unitId);
        }

        $positions = $filteredEmployeesForPos
            ->map(function ($emp) {
                return $emp['position'] ?? $emp['subject_position'] ?? null;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();

        // 1. Filter the entire employee list first
        $rawEmployees = collect($rawEmployeesForPos);

        if (!empty($unitId)) {
            $rawEmployees = $rawEmployees->filter(fn($e) => isset($e['unit_id']) && $e['unit_id'] == $unitId);
        }
        if (!empty($search)) {
            $rawEmployees = $rawEmployees->filter(function($e) use ($search) {
                return stripos($e['name'], $search) !== false 
                    || (isset($e['zkteco_uid']) && stripos((string)$e['zkteco_uid'], $search) !== false) 
                    || (isset($e['nuptk']) && stripos($e['nuptk'], $search) !== false);
            });
        }
        if (!empty($position)) {
            if (!$positions->contains($position)) {
                $position = null;
            } else {
                $rawEmployees = $rawEmployees->filter(function($e) use ($position) {
                    $empPos = $e['position'] ?? $e['subject_position'] ?? '';
                    return $empPos == $position;
                });
            }
        }
        $employeesCollection = $rawEmployees->sort(function ($a, $b) {
            $unitCompare = strcmp($a['unit_name'] ?? '', $b['unit_name'] ?? '');
            if ($unitCompare !== 0) {
                return $unitCompare;
            }
            return strcmp($a['name'] ?? '', $b['name'] ?? '');
        });
        $employeesCollection = \App\Support\AttendanceEmployeeHelper::prepareCollection($employeesCollection, $unitId);
        $total = $employeesCollection->count();

        // 2. Paginate employees list first
        $perPageReq = $request->query('per_page', 50);
        $perPage = $perPageReq === 'all' ? ($total > 0 ? $total : 1) : (int) $perPageReq;
        $page = (int) $request->query('page', 1);
        
        $paginatedEmployees = $employeesCollection->slice(($page - 1) * $perPage, $perPage)->values();

        // 3. ONLY run attendance matrix reports for the paginated subset of employees!
        $reports = $this->generateReportsDataForCollection($startDate, $endDate, $paginatedEmployees);

        $paginatedReports = new \Illuminate\Pagination\LengthAwarePaginator(
            $reports,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $schoolUnits = \App\Models\SchoolUnit::where('is_active', true)->orderBy('name')->get();
        $startDateReq = $startDate->format('Y-m-d');
        $endDateReq = $endDate->format('Y-m-d');

        return view('attendance-logs.index', compact('paginatedReports', 'schoolUnits', 'month', 'startDateReq', 'endDateReq', 'positions', 'position'));
    }

    public function export(Request $request)
    {
        ini_set('memory_limit', '512M');
        ini_set('max_execution_time', 300);
        
        $cutoffDate = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
        $month = $request->query('month');
        if (empty($month)) {
            $today = now();
            $month = $today->day > $cutoffDate ? $today->copy()->startOfMonth()->addMonth()->format('Y-m') : $today->format('Y-m');
        }
        $monthCarbon = \Carbon\Carbon::parse($month . '-01');
        
        $endDate = $monthCarbon->copy()->setDay($cutoffDate)->endOfDay();
        $startDate = $monthCarbon->copy()->subMonth()->setDay($cutoffDate + 1)->startOfDay();

        $search = $request->query('search');
        $unitId = $request->query('unit_id');
        $position = $request->query('position');

        $reports = $this->generateReportsData($startDate, $endDate, $search, $unitId, $position);

        $format = $request->query('format', 'excel');
        
        $periodeStr = $startDate->format('d M Y') . ' - ' . $endDate->format('d M Y');
        $unitName = "Semua_Unit";
        if (!empty($unitId)) {
            $schoolUnit = \App\Models\SchoolUnit::find($unitId);
            if ($schoolUnit) $unitName = str_replace(' ', '_', $schoolUnit->name);
        }
        $searchStr = !empty($search) ? '_Pencarian_' . preg_replace('/[^A-Za-z0-9]/', '', $search) : '';
        $baseFileName = 'Matriks_Absensi_' . $unitName . '_' . $month . $searchStr;
        
        $start = $startDate->copy();
        $end = clone $endDate;
        $dates = [];
        while($start <= $end) {
            $dates[] = $start->copy();
            $start->addDay();
        }

        if ($format === 'pdf') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('attendance-logs.export-pdf', compact('reports', 'periodeStr', 'unitId', 'dates'))
                ->setPaper('a4', 'landscape');
            $response = $pdf->download($baseFileName . ".pdf");
            if ($request->filled('download_token')) {
                setcookie('download_token', $request->query('download_token'), time() + 60, '/', '', false, false);
            }
            return $response;
        }

        // Generate Excel
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Matriks Absensi');

        // Headers
        $sheet->setCellValue('A1', 'NO');
        $sheet->setCellValue('B1', 'NAMA PEGAWAI');
        
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(30);
        
        $colIndex = 3; // C
        foreach ($dates as $dateObj) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue($colLetter . '1', $dateObj->translatedFormat('D') . ", " . $dateObj->format('d/M'));
            $sheet->getColumnDimension($colLetter)->setWidth(12);
            if ($dateObj->isSunday()) {
                $sheet->getStyle($colLetter . '1')->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED));
            }
            $colIndex++;
        }

        // Header Styling
        $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex - 1);
        $headerRange = 'A1:' . $lastColLetter . '1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setARGB('FFD9E1F2');
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal('center');
        $sheet->getStyle('B1')->getAlignment()->setHorizontal('left');

        $sheet->freezePane('C2');

        // Populate Data
        $row = 2;
        $no = 1;
        foreach ($reports as $report) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $report['employee']['name'] ?? '-');
            
            $colIndex = 3;
            foreach ($dates as $date) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                $dateStr = $date->format('Y-m-d');
                $detail = $report['daily_details'][$dateStr] ?? null;
                
                $cellValue = '-';
                if ($detail) {
                    $cellStyle = $sheet->getStyle($colLetter . $row);
                    $cellStyle->getAlignment()->setWrapText(true)->setHorizontal('center')->setVertical('center');
                    
                    if ($detail['status'] === 'Hadir') {
                        $in = $detail['check_in'] ?? '-';
                        $out = $detail['check_out'] ?? '-';

                        $inColorHex = 'FF047857'; // Green On-time
                        if (!empty($detail['is_red_late'])) {
                            // Red Late (> 07:25 for non-roster)
                            $inColorHex = 'FFE11D48';
                        } elseif (!empty($detail['is_late'])) {
                            // Yellow Late (<= 07:25 or roster late)
                            $inColorHex = 'FFD97706';
                        }

                        $richText = new \PhpOffice\PhpSpreadsheet\RichText\RichText();
                        $inRun = $richText->createTextRun($in);
                        $inRun->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color($inColorHex));

                        if (!empty($detail['pending_leave'])) {
                            $pRun = $richText->createTextRun("\n" . $detail['pending_leave']['leave_code']);
                            $pRun->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF9CA3AF'));
                        }

                        $outRun = $richText->createTextRun("\n" . $out);
                        $outRun->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

                        $cellValue = $richText;
                    } elseif ($detail['status'] === 'Alfa') {
                        $cellValue = 'A';
                        if (!empty($detail['pending_leave'])) {
                            $cellValue = "A\n" . $detail['pending_leave']['leave_code'];
                        }
                        $cellStyle->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFBE123C'));
                    } elseif ($detail['status'] === 'Cuti/Izin') {
                        $leaveCode = $detail['leave_code'] ?? 'I';
                        $isPending = !empty($detail['is_pending']);
                        $in = $detail['check_in'] ?? null;
                        $out = $detail['check_out'] ?? null;
                        
                        $excelColorMap = [
                            'S' => 'FFD97706', // Warm Amber
                            'I' => 'FF9333EA', // Purple
                            'C' => 'FF2563EB', // Blue
                            'H' => 'FF059669', // Emerald/Green
                        ];

                        $leaveColorHex = $excelColorMap[$leaveCode] ?? 'FF2563EB';

                        if ($in || $out) {
                            $inColorHex = !empty($detail['is_red_late']) ? 'FFE11D48' : (!empty($detail['is_late']) ? 'FFD97706' : 'FF047857');
                            
                            $richText = new \PhpOffice\PhpSpreadsheet\RichText\RichText();
                            $inRun = $richText->createTextRun($in ?: '-');
                            if ($in) {
                                $inRun->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color($inColorHex));
                            } else {
                                $inRun->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF94A3B8'));
                            }

                            $leaveRun = $richText->createTextRun("\n" . $leaveCode . ($isPending ? ' (P)' : ''));
                            $leaveRun->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color($leaveColorHex));
                            if ($isPending) {
                                $leaveRun->getFont()->setItalic(true);
                            }

                            $outRun = $richText->createTextRun("\n" . ($out ?: '-'));
                            $outRun->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

                            $cellValue = $richText;
                        } else {
                            $cellValue = $leaveCode . ($isPending ? ' (P)' : '');
                            $cellStyle->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color($leaveColorHex));
                            if ($isPending) {
                                $cellStyle->getFont()->setItalic(true);
                            }
                        }
                    } elseif ($detail['status'] === 'Libur' || $detail['status'] === 'Off') {
                        $cellValue = 'OFF';
                        $cellStyle->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF94A3B8'));
                    }
                } else {
                    if ($date->isSunday()) {
                        $cellValue = 'OFF';
                        $sheet->getStyle($colLetter . $row)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF94A3B8'));
                    }
                }
                
                $sheet->setCellValue($colLetter . $row, $cellValue);
                if ($cellValue === 'A' || $cellValue === 'L' || $cellValue === '-' || ($detail && ($detail['status'] ?? '') === 'Cuti/Izin')) {
                    $sheet->getStyle($colLetter . $row)->getAlignment()->setHorizontal('center')->setVertical('center');
                }
                $colIndex++;
            }
            $row++;
        }

        $dataRange = 'A1:' . $lastColLetter . ($row - 1);
        $sheet->getStyle($dataRange)->getBorders()->getAllBorders()
              ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        $filename = $baseFileName . '.xlsx';
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $responseHeaders = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ];

        $response = response()->stream(function () use ($writer) {
            $writer->save('php://output');
        }, 200, $responseHeaders);

        if ($request->filled('download_token')) {
            setcookie('download_token', $request->query('download_token'), time() + 60, '/', '', false, false);
        }

        return $response;
    }

    public function clear()
    {
        AttendanceLog::truncate();
        return redirect()->route('attendance-logs.index')->with('success', 'Semua log absensi berhasil dikosongkan.');
    }

    /**
     * Fetch and index picket schedules and swaps across all school units.
     */
    private function getPicketDataIndexed(string $startDateReq, string $endDateReq): array
    {
        $picketData = $this->service->getAllPicketAssignments($startDateReq, $endDateReq);
        $schedules = $picketData['schedules'] ?? [];
        $swaps = $picketData['swaps'] ?? [];

        $schedulesMap = [];
        foreach ($schedules as $ps) {
            $pKey = ($ps['school_unit_id'] ?? '') . '_' . ($ps['employee_id'] ?? '') . '_' . ($ps['day_of_week'] ?? '');
            $schedulesMap[$pKey] = $ps;
        }

        $swapOverrides = [];
        foreach ($swaps as $sw) {
            $swUnit = $sw['school_unit_id'] ?? '';
            $reqId = $sw['requester_id'] ?? null;
            $targetId = $sw['target_employee_id'] ?? null;
            $reqDate = $sw['requested_date'] ?? null;
            $targetDate = $sw['target_date'] ?? null;

            if ($reqDate) {
                if ($reqId) {
                    $swapOverrides[$swUnit . '_' . $reqId . '_' . $reqDate] = ['action' => 'released'];
                }
                if ($targetId) {
                    $swapOverrides[$swUnit . '_' . $targetId . '_' . $reqDate] = [
                        'action' => 'assigned',
                        'start_time' => '06:30:00',
                        'picket_area_name' => 'Tukar Piket',
                    ];
                }
            }

            if ($targetDate) {
                if ($targetId) {
                    $swapOverrides[$swUnit . '_' . $targetId . '_' . $targetDate] = ['action' => 'released'];
                }
                if ($reqId) {
                    $swapOverrides[$swUnit . '_' . $reqId . '_' . $targetDate] = [
                        'action' => 'assigned',
                        'start_time' => '06:30:00',
                        'picket_area_name' => 'Tukar Piket',
                    ];
                }
            }
        }

        return [
            'schedulesMap' => $schedulesMap,
            'swapOverrides' => $swapOverrides,
        ];
    }
}
