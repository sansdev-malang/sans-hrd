<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\BonusSchema;
use App\Models\EmployeeWorkingShift;
use App\Models\Setting;
use App\Models\SchoolUnit;
use App\Services\SchoolUnitService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceBonusReportController extends Controller
{
    protected SchoolUnitService $service;

    public function __construct(SchoolUnitService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $cutoffDate = (int) Setting::get('payroll_cutoff_date', 25);
        $month = $request->query('month');
        if (empty($month)) {
            $today = now();
            $month = $today->day > $cutoffDate ? $today->copy()->startOfMonth()->addMonth()->format('Y-m') : $today->format('Y-m');
        }
        $unitId = $request->query('unit_id');
        $monthCarbon = Carbon::parse($month . '-01');
        
        $endDate = $monthCarbon->copy()->setDay($cutoffDate)->endOfDay();
        $startDate = $monthCarbon->copy()->subMonth()->setDay($cutoffDate + 1)->startOfDay();

        $startDateReq = $startDate->format('Y-m-d');
        $endDateReq = $endDate->format('Y-m-d');

        // Fetch Active Global Bonus Schema as default fallback
        $activeSchema = BonusSchema::with('tiers')
            ->where('is_active', true)
            ->where(function($q) {
                $q->where('calculation_mode', 'late_tolerance')
                  ->orWhereNull('calculation_mode');
            })
            ->first()
            ?: BonusSchema::with('tiers')->where('is_active', true)->first();

        // Fetch Employees (active only for bonus calculation)
        $rawEmployees = $this->service->getAllEmployees(true);
        
        // Extract unique positions
        $filteredEmployeesForPos = collect($rawEmployees);
        if (!empty($unitId)) {
            $filteredEmployeesForPos = $filteredEmployeesForPos->filter(fn($emp) => ($emp['unit_id'] ?? '') == $unitId);
        }

        $positions = $filteredEmployeesForPos
            ->map(function ($emp) {
                return $emp['position'] ?? $emp['subject_position'] ?? null;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $employeesCollection = collect($rawEmployees)->sort(function ($a, $b) {
            $unitCompare = strcmp($a['unit_name'] ?? '', $b['unit_name'] ?? '');
            if ($unitCompare !== 0) {
                return $unitCompare;
            }
            return strcmp($a['name'] ?? '', $b['name'] ?? '');
        })->values();

        if (!empty($unitId)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($unitId) {
                return ($emp['unit_id'] ?? '') == $unitId;
            });
        }
        $employeesCollection = \App\Support\AttendanceEmployeeHelper::prepareCollection($employeesCollection, $unitId);
        $position = $request->query('position');
        if (!empty($position)) {
            if (!$positions->contains($position)) {
                $position = null;
            } else {
                $employeesCollection = $employeesCollection->filter(function ($emp) use ($position) {
                    return ($emp['position'] ?? $emp['subject_position'] ?? '') === $position;
                });
            }
        }

        // Apply search filter
        $search = $request->query('search');
        if (!empty($search)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($search) {
                return str_contains(strtolower($emp['name'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['nuptk_nip_nik'] ?? ''), strtolower($search));
            });
        }

        // Calculate attendance and bonus data with cross-day night shift matching
        $reports = $this->calculateBonusReportData($startDate, $endDate, $employeesCollection, $cutoffDate);

        // Convert array to a length-aware paginator for the view
        $total = count($reports);
        
        $perPageReq = $request->query('per_page', 50);
        $perPage = $perPageReq === 'all' ? ($total > 0 ? $total : 1) : (int) $perPageReq;
        
        $page = $request->query('page', 1);
        $paginatedReports = new \Illuminate\Pagination\LengthAwarePaginator(
            array_slice($reports, ($page - 1) * $perPage, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $totalSemuaBonus = collect($reports)->sum('bonus_nominal');
        $schoolUnits = SchoolUnit::where('is_active', true)->get();

        return mobile_view('bonus-reports.index', compact('paginatedReports', 'schoolUnits', 'activeSchema', 'month', 'startDateReq', 'endDateReq', 'cutoffDate', 'totalSemuaBonus', 'positions', 'position'));
    }

    public function export(Request $request)
    {
        $cutoffDate = (int) Setting::get('payroll_cutoff_date', 25);
        $month = $request->query('month');
        if (empty($month)) {
            $today = now();
            $month = $today->day > $cutoffDate ? $today->copy()->startOfMonth()->addMonth()->format('Y-m') : $today->format('Y-m');
        }
        $unitId = $request->query('unit_id');
        $format = $request->query('format', 'excel'); // 'excel' or 'pdf'
        $monthCarbon = Carbon::parse($month . '-01');
        
        $endDate = $monthCarbon->copy()->setDay($cutoffDate)->endOfDay();
        $startDate = $monthCarbon->copy()->subMonth()->setDay($cutoffDate + 1)->startOfDay();

        $rawEmployees = $this->service->getAllEmployees(true);
        $employeesCollection = collect($rawEmployees)->sort(function ($a, $b) {
            $unitCompare = strcmp($a['unit_name'] ?? '', $b['unit_name'] ?? '');
            if ($unitCompare !== 0) {
                return $unitCompare;
            }
            return strcmp($a['name'] ?? '', $b['name'] ?? '');
        })->values();

        if (!empty($unitId)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($unitId) {
                return ($emp['unit_id'] ?? '') == $unitId;
            });
        }
        $employeesCollection = \App\Support\AttendanceEmployeeHelper::prepareCollection($employeesCollection, $unitId);

        // Apply position filter
        $position = $request->query('position');
        if (!empty($position)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($position) {
                return ($emp['position'] ?? $emp['subject_position'] ?? '') === $position;
            });
        }

        $search = $request->query('search');
        if (!empty($search)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($search) {
                return stripos($emp['name'], $search) !== false || stripos($emp['nuptk'] ?? '', $search) !== false;
            });
        }

        if ($employeesCollection->isEmpty()) {
            return back()->with('error', 'Tidak ada data pegawai untuk diekspor pada filter ini.');
        }

        // Calculate attendance and bonus data with cross-day night shift matching
        $reports = $this->calculateBonusReportData($startDate, $endDate, $employeesCollection, $cutoffDate);
        $totalSemuaBonus = collect($reports)->sum('bonus_nominal');

        $periodeStr = $startDate->format('d M Y') . ' - ' . $endDate->format('d M Y');

        $dates = [];
        $start = $startDate->copy();
        while($start <= $endDate) {
            $dates[] = $start->copy();
            $start->addDay();
        }

        $unitName = 'Semua_Unit';
        if ($unitId) {
            $unitObj = SchoolUnit::find($unitId);
            if ($unitObj) {
                $unitName = str_replace(' ', '_', $unitObj->name);
            }
        }
        
        $searchStr = '';
        $searchQuery = $request->query('search');
        if (!empty($searchQuery)) {
            $searchStr = '_Pencarian_' . preg_replace('/[^a-zA-Z0-9]+/', '_', $searchQuery);
        }
        
        $baseFileName = "Rekap_Uang_Kehadiran_{$unitName}_{$month}{$searchStr}";

        if ($format === 'pdf') {
            ini_set('memory_limit', '512M');
            set_time_limit(300);
            
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('bonus-reports.export-pdf', compact('reports', 'periodeStr', 'totalSemuaBonus', 'unitId', 'dates'))
                ->setPaper('a4', 'landscape');
            return $pdf->download($baseFileName . ".pdf");
        } 
        
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'No');
        $sheet->setCellValue('B1', 'Nama Pegawai');
        $sheet->setCellValue('C1', 'Unit');
        $sheet->setCellValue('D1', 'Total Uang Kehadiran (Rp)');

        // Build dynamic date headers starting from column E (Index 5)
        $colIndex = 5;
        $hari = [0 => 'MIN', 1 => 'SEN', 2 => 'SEL', 3 => 'RAB', 4 => 'KAM', 5 => 'JUM', 6 => 'SAB'];
        foreach($dates as $date) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $dayName = $hari[$date->dayOfWeek];
            $sheet->setCellValue($colLetter . '1', $dayName . "\n" . $date->format('d/m'));
            if ($date->dayOfWeek == 0) {
                $sheet->getStyle($colLetter . '1')->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED));
            }
            $colIndex++;
        }

        $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex - 1);

        $sheet->getStyle('A1:' . $lastColLetter . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $lastColLetter . '1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFEFEFEF');
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getStyle('A1:' . $lastColLetter . '1')->getAlignment()->setWrapText(true)
            ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            
        $row = 2;
        $no = 1;
        foreach ($reports as $report) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $report['employee']['name']);
            $sheet->setCellValue('C' . $row, $report['employee']['unit']['name'] ?? ($report['employee']['unit_name'] ?? '-'));
            $sheet->setCellValue('D' . $row, $report['bonus_nominal']);
            
            $colIdx = 5;
            foreach($dates as $date) {
                $dateStr = $date->format('Y-m-d');
                $detail = $report['daily_details'][$dateStr] ?? null;
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
                
                if ($detail) {
                    if ($detail['bonus_nominal'] > 0) {
                        $sheet->setCellValue($colLetter . $row, $detail['bonus_nominal']);
                    } else {
                        $sheet->setCellValue($colLetter . $row, '0k');
                        $sheet->getStyle($colLetter . $row)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED));
                    }
                } else {
                    $sheet->setCellValue($colLetter . $row, 'OFF');
                }
                
                // Align center
                $sheet->getStyle($colLetter . $row)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $colIdx++;
            }
            $row++;
        }
        
        $sheet->setCellValue('C' . $row, 'TOTAL:');
        $sheet->getStyle('C' . $row)->getFont()->setBold(true);
        $sheet->setCellValue('D' . $row, $totalSemuaBonus);
        $sheet->getStyle('D' . $row)->getFont()->setBold(true);
        
        $sheet->getStyle('D2:D'.$row)->getNumberFormat()->setFormatCode('#,##0');
        
        foreach(range(1, $colIndex - 1) as $c) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $sheet->freezePane('E2');
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = $baseFileName . ".xlsx";
        
        ob_end_clean(); // Make sure no whitespace is output before the file
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        
        $writer->save('php://output');
        exit;
    }

    /**
     * Calculate Attendance Bonus Report data with shift window matching (handles cross-day night shifts).
     */
    public function calculateBonusReportData(Carbon $startDate, Carbon $endDate, $employeesCollection, int $cutoffDate): array
    {
        $startDateReq = $startDate->format('Y-m-d');
        $endDateReq = $endDate->format('Y-m-d');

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

        $employeesCollection = \App\Support\AttendanceEmployeeHelper::prepareCollection(collect($employeesCollection), 'preserve');
        $employeeIds = $employeesCollection->pluck('id')->filter()->toArray();
        $uids = $employeesCollection->pluck('effective_uid')->filter()->toArray();

        // 1. Fetch Attendance Logs spanning -1 day 12:00 to +1 day 12:00 for cross-day / night shifts (machine + app)
        $attendanceLogs = \App\Support\AttendanceEmployeeHelper::mapTimestampArraysByEffectiveUid(
            $employeesCollection,
            $startDate->copy()->subDay()->format('Y-m-d 12:00:00'),
            $endDate->copy()->addDay()->format('Y-m-d 12:00:00')
        );
        unset($uLogs);

        // 2. Pre-fetch Assigned Shifts (including pre-mutation shifts up to H-1 TMT)
        $assignedShifts = \App\Support\AttendanceEmployeeHelper::loadShiftsGrouped(
            $employeesCollection,
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        );

        // 3. Pre-fetch Holidays
        $holidays = \App\Models\Holiday::all();
        $holidayAdjustments = \App\Models\HolidayAdjustment::all();
        $holidayRewards = \App\Models\HolidayReward::where('end_date', '>=', $startDate->format('Y-m-d'))
            ->where('start_date', '<=', $endDate->format('Y-m-d'))
            ->get();
        $schoolUnitsList = SchoolUnit::all();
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

        // 4. Pre-fetch Leaves (including pre-mutation leaves up to H-1 TMT)
        $leaves = \App\Support\AttendanceEmployeeHelper::loadLeavesGrouped(
            $employeesCollection,
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d'),
            ['Approved']
        );

        // 5. Pre-fetch Picket Schedules & Swaps
        $picketData = $this->getPicketDataIndexed($startDateReq, $endDateReq);
        $picketSchedulesMap = $picketData['schedulesMap'];
        $picketSwapOverrides = $picketData['swapOverrides'];
        $defaultPicketEffectiveDate = Carbon::parse('2026-10-01')->subMonth()->setDay($cutoffDate + 1)->format('Y-m-d');
        $globalPicketEffectiveDate = Setting::get('picket_bonus_effective_date', $defaultPicketEffectiveDate);
        
        $unitPicketEffectiveDates = [];
        foreach ($schoolUnitsList as $su) {
            $unitPicketEffectiveDates[$su->id] = Setting::get('picket_effective_date_' . $su->id, $globalPicketEffectiveDate);
        }

        $reports = [];

        foreach ($employeesCollection as $emp) {
            $uid = $emp['effective_uid'] ?? $emp['zkteco_uid'] ?? null;
            $empId = $emp['id'] ?? null;
            $unit = $emp['unit_id'] ?? null;

            if (!$uid || !$empId) continue;

            $userLogs = $attendanceLogs[(string)$uid] ?? [];

            $totalPresent = 0;
            $totalLateMinutes = 0;
            $totalLateCount = 0;
            $totalAbsent = 0;
            $totalBonusNominal = 0;
            $dailyDetails = [];

            $currentDate = $startDate->copy();
            while ($currentDate <= $endDate) {
                $dateStr = $currentDate->format('Y-m-d');
                $dayOfWeek = $currentDate->dayOfWeek; // 0 (Sun) - 6 (Sat)

                // Check Reward Holiday & Annual Leave
                $hrMatch = \App\Models\HolidayReward::resolveForEmployeeDate($holidayRewards, $dateStr, $unit, $empId);
                $isRewardHoliday = $hrMatch['is_reward'];
                $rewardHolidayName = $hrMatch['reward_name'];
                $rewardGetsBonus = $hrMatch['reward_gets_bonus'];
                $isAnnualLeave = $hrMatch['is_annual_leave'];
                $annualLeaveName = $hrMatch['annual_leave_name'];
                $annualLeaveGetsBonus = $hrMatch['annual_leave_gets_bonus'];

                // Skip Holidays only for non-shift workers
                $empUnitKey = ($unit && isset($unitHolidays[$unit])) ? $unit : '';
                $isHoliday = ($unitHolidays[$empUnitKey][$dateStr] ?? false);
                if ($isHoliday && !$isRewardHoliday) {
                    $isShiftOnDate = false;
                    $shiftKey = $unit . '_' . $empId;
                    if (isset($assignedShifts[$shiftKey])) {
                        foreach ($assignedShifts[$shiftKey] as $assignment) {
                            $assignStartDate = substr($assignment->start_date, 0, 10);
                            $assignEndDate = $assignment->end_date ? substr($assignment->end_date, 0, 10) : null;
                            if ($dateStr >= $assignStartDate && (!$assignEndDate || $dateStr <= $assignEndDate)) {
                                if ($assignment->workingShift->is_shift) {
                                    $isShiftOnDate = true;
                                }
                                break;
                            }
                        }
                    }

                    if (!$isShiftOnDate) {
                        $currentDate->addDay();
                        continue;
                    }
                }

                // Check Leaves
                $isOnLeave = false;
                $leaveType = null;
                $getsBonus = false;
                $hasRequiresAttendanceLeave = false;
                $activeLeave = null;
                $leaveKey = $unit . '_' . $empId;
                if (isset($leaves[$leaveKey])) {
                    foreach ($leaves[$leaveKey] as $leave) {
                        $leaveStart = substr($leave->start_date, 0, 10);
                        $leaveEnd = substr($leave->end_date, 0, 10);
                        if ($dateStr >= $leaveStart && $dateStr <= $leaveEnd) {
                            $isOnLeave = true;
                            $leaveType = $leave->type_name;
                            $getsBonus = $leave->gets_presence_bonus || ($leaveType === 'Dinas') || ($leave->status_code === 'H');
                            $hasRequiresAttendanceLeave = (bool) $leave->requires_attendance;
                            $activeLeave = $leave;
                            break;
                        }
                    }
                }
                if ($isOnLeave && !$getsBonus && !$hasRequiresAttendanceLeave && !$isRewardHoliday && !$isAnnualLeave) {
                    $currentDate->addDay();
                    continue;
                }

                // Check Shift Assignment
                $hasShiftToday = false;
                $isShiftWorker = false;
                $shiftStartTime = null;
                $shiftEndTime = null;
                $shiftName = null;
                $shiftKey = $unit . '_' . $empId;
                $activeAssignmentOnDate = null;

                if (isset($assignedShifts[$shiftKey])) {
                    foreach ($assignedShifts[$shiftKey] as $assignment) {
                        if ($assignment->workingShift?->is_shift) {
                            $isShiftWorker = true;
                        }
                        $assignStartDate = substr($assignment->start_date, 0, 10);
                        $assignEndDate = $assignment->end_date ? substr($assignment->end_date, 0, 10) : null;
                        if ($dateStr >= $assignStartDate && (!$assignEndDate || $dateStr <= $assignEndDate)) {
                            $activeAssignmentOnDate = $assignment;
                            $detail = $assignment->workingShift->details->where('day_of_week', $dayOfWeek)->first();
                            if ($detail && !$detail->is_off) {
                                $hasShiftToday = true;
                                $shiftStartTime = $detail->start_time;
                                $shiftEndTime = $detail->end_time;
                                $shiftName = $assignment->workingShift->name;
                            }
                            break;
                        }
                    }
                }

                // Check Picket Duty
                $isPicketToday = false;
                $picketAreaName = null;
                $picketStartTime = '06:30:00';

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

                if ($hasShiftToday || $isRewardHoliday) {
                    $shiftStartTime = $shiftStartTime ?: '07:00:00';
                    $shiftEndTime = $shiftEndTime ?: '15:00:00';
                    $shiftName = $shiftName ?: 'Shift Reguler';
                    if ($isPicketToday) {
                        $shiftStartTime = $picketStartTime;
                    }

                    // Shift windows (handling cross-day night shifts)
                    $isNightShift = $shiftStartTime > $shiftEndTime;
                    $expectedIn = Carbon::parse($dateStr . ' ' . $shiftStartTime);
                    $expectedOut = Carbon::parse($dateStr . ' ' . $shiftEndTime);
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
                        $ts = Carbon::parse($tsStr);
                        if ($ts->between($inStart, $inEnd)) {
                            if (!$checkInLog || $ts < Carbon::parse($checkInLog)) {
                                $checkInLog = $tsStr;
                            }
                        }
                        if ($ts->between($outStart, $outEnd)) {
                            if (!$checkOutLog || $ts > Carbon::parse($checkOutLog)) {
                                $checkOutLog = $tsStr;
                            }
                        }
                    }

                    // Disambiguation
                    if ($checkInLog && $checkOutLog && $checkInLog === $checkOutLog) {
                        $diffIn = abs(Carbon::parse($checkInLog)->diffInMinutes($expectedIn));
                        $diffOut = abs(Carbon::parse($checkOutLog)->diffInMinutes($expectedOut));
                        if ($diffIn < $diffOut) {
                            $checkOutLog = null;
                        } else {
                            $checkInLog = null;
                        }
                    }

                    if ($checkInLog && $checkOutLog && $checkInLog !== $checkOutLog) {
                        if (Carbon::parse($checkInLog)->diffInHours(Carbon::parse($checkOutLog)) < 2) {
                            $diffIn = abs(Carbon::parse($checkInLog)->diffInMinutes($expectedIn));
                            $diffOut = abs(Carbon::parse($checkOutLog)->diffInMinutes($expectedOut));
                            if ($diffIn < $diffOut) {
                                $checkOutLog = null;
                            } else {
                                $checkInLog = null;
                            }
                        }
                    }

                    $currentSchema = null;
                    if ($isPicketToday && $picketBonusSchema) {
                        $currentSchema = $picketBonusSchema;
                    } else {
                        if ($activeAssignmentOnDate && $activeAssignmentOnDate->bonus_schema_id) {
                            $currentSchema = $allBonusSchemas->get($activeAssignmentOnDate->bonus_schema_id);
                        }
                        if (!$currentSchema && !empty($emp['unit_name'])) {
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

                    $dailyLateMinutes = 0;
                    $earlyMinutes = 0;
                    $isLate = false;
                    $isRedLate = false;
                    $isEarlyCheckout = false;
                    $earlyCheckoutMinutes = 0;
                    $checkInColor = 'slate';
                    $checkOutColor = 'slate';
                    $dailyStatus = 'Absent';
                    $dailyCheckIn = null;
                    $dailyCheckOut = null;
                    $dailyBonus = 0;
                    $dailyTierLevel = null;

                    $isKedinasan = false;
                    if ($isOnLeave && $activeLeave) {
                        $ltLower = strtolower($leaveType ?? $activeLeave->type ?? $activeLeave->type_name ?? '');
                        if (str_contains($ltLower, 'dinas') || str_contains($ltLower, 'kedinasan')) {
                            $isKedinasan = true;
                        }
                    }
                    $isDinas = ($isOnLeave && $getsBonus && (!$hasRequiresAttendanceLeave || $isKedinasan));

                    if ($checkInLog || $checkOutLog || $isDinas || $isRewardHoliday || $isAnnualLeave) {
                        if ($isRewardHoliday) {
                            $dailyStatus = 'Reward Libur';
                            $dailyCheckIn = 'REWARD';
                            $dailyCheckOut = 'REWARD';
                            if ($rewardGetsBonus) {
                                $totalPresent++;
                            }
                        } elseif ($isAnnualLeave && !$checkInLog && !$checkOutLog) {
                            $dailyStatus = 'Cuti Tahunan';
                            $dailyCheckIn = 'CUTI';
                            $dailyCheckOut = 'CUTI';
                            if ($annualLeaveGetsBonus) {
                                $totalPresent++;
                            }
                        } elseif ($isKedinasan || $isDinas) {
                            $dailyStatus = ($leaveType ?: 'Dinas');
                            $dailyCheckIn = $checkInLog ? substr($checkInLog, 11, 5) : 'DINAS';
                            $dailyCheckOut = $checkOutLog ? substr($checkOutLog, 11, 5) : ($checkInLog ? '-' : 'DINAS');
                            $totalPresent++;
                        } else {
                            $dailyStatus = 'Present';
                            $dailyCheckIn = $checkInLog ? substr($checkInLog, 11, 5) : 'Tidak Hadir';
                            $dailyCheckOut = $checkOutLog ? substr($checkOutLog, 11, 5) : '-';
                            $totalPresent++;
                        }

                        // Calculate Early / Late / Early Checkout via shared timing helper
                        if (($checkInLog || $checkOutLog) && !$isDinas && !$isRewardHoliday && !$isKedinasan) {
                            $isForgiven = $hasRequiresAttendanceLeave && $activeLeave && (!$activeLeave->gets_presence_bonus && $activeLeave->status_code !== 'H');
                            $timing = \App\Support\AttendanceEmployeeHelper::evaluateDailyTimings(
                                $dateStr,
                                $checkInLog ? substr($checkInLog, 11, 5) : null,
                                $checkOutLog ? substr($checkOutLog, 11, 5) : null,
                                substr($shiftStartTime, 0, 5),
                                substr($shiftEndTime, 0, 5),
                                $isPicketToday,
                                \App\Support\AttendanceEmployeeHelper::isShiftExemptEmployee($emp, $isShiftWorker),
                                $isForgiven
                            );
                            $dailyLateMinutes = $timing['late_minutes'];
                            $earlyMinutes = $timing['early_minutes'];
                            $isLate = $timing['is_late'];
                            $isRedLate = $timing['is_red_late'];
                            $isEarlyCheckout = $timing['is_early_checkout'];
                            $earlyCheckoutMinutes = $timing['early_checkout_minutes'];
                            $checkInColor = $timing['check_in_color'];
                            $checkOutColor = $timing['check_out_color'];

                            if ($isLate) {
                                $totalLateCount++;
                                $totalLateMinutes += $dailyLateMinutes;
                            }
                        }

                        // Calculate Daily Bonus
                        $schemaMode = $currentSchema ? ($currentSchema->calculation_mode ?? 'early_arrival') : 'early_arrival';

                        if ($currentSchema && $currentSchema->tiers->count() > 0) {
                            if (($isRewardHoliday && $rewardGetsBonus) || $isDinas || $isKedinasan || ($isAnnualLeave && $annualLeaveGetsBonus && !$checkInLog && !$checkOutLog)) {
                                $bestTier = $currentSchema->tiers->sortByDesc('nominal')->first();
                                if ($bestTier) {
                                    $dailyBonus = $bestTier->nominal;
                                    $dailyTierLevel = $bestTier->tier_level;
                                }
                            } elseif ($checkInLog) {
                                if ($schemaMode === 'early_arrival') {
                                    if ($dailyLateMinutes > 0) {
                                        $baseTier = $currentSchema->tiers->first(function($t) {
                                            return ($t->min_early_minutes ?? 0) == 0;
                                        });
                                        if ($baseTier && $baseTier->nominal > 0) {
                                            $dailyBonus = $baseTier->nominal;
                                            $dailyTierLevel = $baseTier->tier_level;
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
                                    $qualifyingTiers = $currentSchema->tiers->filter(function($tier) use ($dailyLateMinutes) {
                                        return $dailyLateMinutes <= $tier->max_late_minutes;
                                    })->sortByDesc('nominal');

                                    if ($qualifyingTiers->count() > 0) {
                                        $bestTier = $qualifyingTiers->first();
                                        $dailyBonus = $bestTier->nominal;
                                        $dailyTierLevel = $bestTier->tier_level;
                                    }
                                }
                            }
                        }

                        $totalBonusNominal += $dailyBonus;
                    } else {
                        $now = Carbon::now('Asia/Jakarta');
                        $shiftStartDateTime = Carbon::parse($dateStr . ' ' . $shiftStartTime, 'Asia/Jakarta');
                        
                        if ($now->lessThan($shiftStartDateTime)) {
                            $dailyStatus = 'Pending';
                        } else {
                            $dailyStatus = 'Absent';
                            $totalAbsent++;
                        }
                    }

                    $dailyDetails[$dateStr] = [
                        'date' => $dateStr,
                        'shift_name' => $shiftName,
                        'shift_start' => substr($shiftStartTime, 0, 5),
                        'shift_end' => substr($shiftEndTime, 0, 5),
                        'check_in' => $dailyCheckIn,
                        'check_out' => $dailyCheckOut,
                        'is_late' => $isLate,
                        'is_red_late' => $isRedLate,
                        'late_minutes' => $dailyLateMinutes,
                        'early_minutes' => $earlyMinutes,
                        'is_early_checkout' => $isEarlyCheckout,
                        'early_checkout_minutes' => $earlyCheckoutMinutes,
                        'check_in_color' => $checkInColor,
                        'check_out_color' => $checkOutColor,
                        'status' => $dailyStatus,
                        'bonus_nominal' => $dailyBonus,
                        'tier_level' => $dailyTierLevel,
                        'calculation_mode' => $currentSchema ? ($currentSchema->calculation_mode ?? 'early_arrival') : 'early_arrival',
                        'schema_name' => $currentSchema ? $currentSchema->name : null,
                        'is_picket' => $isPicketToday,
                        'picket_area' => $picketAreaName,
                        'picket_start' => $isPicketToday ? substr($picketStartTime, 0, 5) : null,
                        'is_reward_holiday' => $isRewardHoliday,
                        'reward_name' => $rewardHolidayName,
                        'reward_gets_bonus' => $rewardGetsBonus,
                        'is_annual_leave' => $isAnnualLeave,
                        'annual_leave_name' => $annualLeaveName,
                        'annual_leave_gets_bonus' => $annualLeaveGetsBonus,
                    ];
                } else {
                    $dailyDetails[$dateStr] = [
                        'date' => $dateStr,
                        'shift_name' => $shiftName,
                        'shift_start' => null,
                        'shift_end' => null,
                        'check_in' => null,
                        'check_out' => null,
                        'is_late' => false,
                        'is_red_late' => false,
                        'late_minutes' => 0,
                        'early_minutes' => 0,
                        'is_early_checkout' => false,
                        'early_checkout_minutes' => 0,
                        'check_in_color' => 'slate',
                        'check_out_color' => 'slate',
                        'status' => 'Off',
                        'bonus_nominal' => 0,
                        'tier_level' => null,
                        'calculation_mode' => null,
                        'schema_name' => null,
                        'is_picket' => false,
                        'picket_area' => null,
                        'picket_start' => null,
                        'is_reward_holiday' => false,
                        'reward_name' => null,
                        'reward_gets_bonus' => false,
                        'is_annual_leave' => false,
                        'annual_leave_name' => null,
                        'annual_leave_gets_bonus' => false,
                    ];
                }

                $currentDate->addDay();
            }

            $reports[] = [
                'employee' => $emp,
                'total_present' => $totalPresent,
                'total_late_minutes' => $totalLateMinutes,
                'total_late_count' => $totalLateCount,
                'total_absent' => $totalAbsent,
                'bonus_nominal' => $totalBonusNominal,
                'daily_details' => $dailyDetails,
            ];
        }

        return $reports;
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
