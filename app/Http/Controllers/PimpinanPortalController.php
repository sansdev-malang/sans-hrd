<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\CentralEmployee;
use App\Models\CentralEmployeeDiploma;
use App\Models\CentralPicketSwap;
use App\Models\EmployeeDocument;
use App\Models\EmployeeWorkingShift;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payslip;
use App\Models\SchoolUnit;
use App\Models\Setting;
use App\Models\User;
use App\Services\CrossUnitLeaveSyncService;
use App\Services\EmployeeDocumentSyncService;
use App\Services\SchoolUnitService;
use App\Support\AttendanceEmployeeHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PimpinanPortalController extends Controller
{
    public function __construct(
        protected SchoolUnitService $unitService,
        protected CrossUnitLeaveSyncService $leaveSyncService,
        protected EmployeeDocumentSyncService $docSyncService
    ) {}

    /**
     * Ganti unit aktif yang sedang dilihat di Portal Pimpinan (untuk pimpinan lintas unit).
     */
    public function switchUnit(Request $request)
    {
        $unitId = (int) ($request->input('unit_id') ?? $request->query('unit_id') ?? 0);
        $user = auth()->user();
        $contexts = $this->leaveSyncService->resolveUserContexts($user);

        if ($unitId > 0 && $contexts->contains(fn ($c) => (int) $c['unit_id'] === $unitId)) {
            session(['pimpinan_active_unit_id' => $unitId]);
        }

        return redirect()->back(fallback: route('pimpinan.dashboard'));
    }

    /**
     * Halaman utama Portal Pimpinan: Jadwal shift hari ini + Check-In/Check-Out + Log hari ini.
     */
    public function dashboard()
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        $today = Carbon::now('Asia/Jakarta');
        $todayStr = $today->format('Y-m-d');
        $todayShift = null;
        $todayPicket = null;
        $todayLogs = collect();
        $todayBonusSummary = null;
        $myReport = null;
        $attendanceState = $this->resolveTodayAttendanceState($todayLogs, null);

        if ($context['employee']) {
            $targetUnitId = $context['target_unit_id'];
            $targetEmpId = $context['target_employee_id'];
            $preparedEmp = $context['prepared_employee'];

            $todayShift = $this->resolveShiftForDate($targetUnitId, $targetEmpId, $today);
            $todayPicket = $this->resolveTodayPicket($context['target_unit'], $targetEmpId, $today);
            $todayLogs = $this->queryTodayLogs($preparedEmp, $todayStr);
            $todayBonusSummary = $this->resolveTodayBonusSummary($preparedEmp, $today);
            $attendanceState = $this->resolveTodayAttendanceState($todayLogs, $todayBonusSummary, $preparedEmp);

            $cutoffDate = (int) Setting::get('payroll_cutoff_date', 25);
            $periodMonth = $today->day > $cutoffDate
                ? $today->copy()->startOfMonth()->addMonth()
                : $today->copy()->startOfMonth();
            $periodStart = $periodMonth->copy()->subMonthNoOverflow()->setDay($cutoffDate + 1)->startOfDay();
            $periodEnd = $periodMonth->copy()->setDay($cutoffDate)->endOfDay();
            $bonusController = app(AttendanceBonusReportController::class);
            $periodReports = $bonusController->calculateBonusReportData(
                $periodStart,
                $periodEnd,
                collect([$preparedEmp]),
                $cutoffDate
            );
            $myReport = $periodReports[0] ?? null;
        }

        $latestAnnouncements = \App\Models\Announcement::with('creator')
            ->where('is_active', true)
            ->orderByDesc('publish_date')
            ->orderByDesc('created_at')
            ->take(4)
            ->get();

        return mobile_view('pimpinan.dashboard', [
            'user' => $user,
            'context' => $context,
            'today' => $today,
            'todayShift' => $todayShift,
            'todayPicket' => $todayPicket,
            'todayLogs' => $todayLogs,
            'todayBonusSummary' => $todayBonusSummary,
            'myReport' => $myReport,
            'attendanceState' => $attendanceState,
            'latestAnnouncements' => $latestAnnouncements,
        ]);
    }

    /**
     * Halaman Jadwal Piket pribadi & matriks piket unit (Yayasan maupun unit sekolah terkait).
     */
    public function pickets(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        $today = Carbon::now('Asia/Jakarta');

        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $targetUnit = $context['target_unit'];
        $targetEmpId = (int) ($context['target_employee_id'] ?? 0);
        $academicYearId = $request->query('academic_year_id');

        $picketData = $targetUnit
            ? $this->unitService->getUnitPicketManagementData($targetUnit, $academicYearId ? (int) $academicYearId : null)
            : ['schedules' => [], 'swaps' => [], 'all_swaps' => [], 'areas' => [], 'academic_years' => [], 'active_academic_year_id' => null];

        $rawSchedules = collect($picketData['schedules'] ?? []);
        $rawAreas = collect($picketData['areas'] ?? [])->where('is_active', true)->values();
        $rawSwaps = collect(! empty($picketData['all_swaps']) ? $picketData['all_swaps'] : ($picketData['swaps'] ?? []));
        $academicYears = collect($picketData['academic_years'] ?? []);
        $selectedYearId = $academicYearId
            ? (int) $academicYearId
            : ($picketData['active_academic_year_id'] ?? ($academicYears->first()['id'] ?? null));

        $areasMap = [];
        foreach ($rawAreas as $area) {
            $areasMap[(string) $area['id']] = [
                'id' => $area['id'],
                'name' => $area['name'] ?? 'Area Piket',
                'duty_hours' => $area['duty_hours'] ?? '06:30 - 07:00',
                'jobs' => $area['jobs'] ?? null,
                'days' => [1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => []],
            ];
        }

        foreach ($rawSchedules as $sched) {
            $areaKey = (string) ($sched['picket_area_id'] ?? $sched['picket_area_name']);
            if (! isset($areasMap[$areaKey])) {
                $areasMap[$areaKey] = [
                    'id' => $sched['picket_area_id'] ?? null,
                    'name' => $sched['picket_area_name'] ?? 'Area Piket',
                    'duty_hours' => $sched['duty_hours'] ?? '06:30 - 07:00',
                    'jobs' => $sched['picket_area_jobs'] ?? null,
                    'days' => [1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => []],
                ];
            }
            $dayNum = (int) ($sched['day_of_week'] ?? 1);
            if (isset($areasMap[$areaKey]['days'][$dayNum])) {
                $areasMap[$areaKey]['days'][$dayNum][] = $sched;
            }
        }

        $myPickets = $targetEmpId > 0
            ? $rawSchedules->filter(fn ($s) => (int) ($s['employee_id'] ?? 0) === $targetEmpId)
                ->sortBy('day_of_week')
                ->values()
            : collect();

        $todayPicket = $targetEmpId > 0
            ? $this->resolveTodayPicketFromData($picketData, $targetEmpId, $today)
            : null;

        $pendingSwapsForMe = collect();
        $mySubmittedSwaps = collect();
        $unitPeers = collect();

        if ($targetUnit && $targetUnit->is_internal && $targetEmpId > 0) {
            $pendingSwapsForMe = $rawSwaps
                ->filter(fn ($sw) => (int) ($sw['target_employee_id'] ?? 0) === $targetEmpId && ($sw['status'] ?? '') === 'pending')
                ->values();

            $mySubmittedSwaps = $rawSwaps
                ->filter(fn ($sw) => (int) ($sw['requester_id'] ?? 0) === $targetEmpId)
                ->values();

            $unitPeers = collect($this->unitService->getAllEmployees('active_only'))
                ->filter(fn ($emp) => (int) ($emp['unit_id'] ?? 0) === (int) $targetUnit->id
                    && empty($emp['is_linked_unit_employee'])
                    && (int) ($emp['id'] ?? 0) !== $targetEmpId)
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        }

        return mobile_view('pimpinan.pickets', [
            'user' => $user,
            'context' => $context,
            'today' => $today,
            'days' => $days,
            'targetUnit' => $targetUnit,
            'targetEmpId' => $targetEmpId,
            'todayPicket' => $todayPicket,
            'myPickets' => $myPickets,
            'areasMatrix' => array_values($areasMap),
            'academicYears' => $academicYears,
            'selectedYearId' => $selectedYearId,
            'pendingSwapsForMe' => $pendingSwapsForMe,
            'mySubmittedSwaps' => $mySubmittedSwaps,
            'unitPeers' => $unitPeers,
        ]);
    }

    /**
     * Ajukan tukar piket mandiri untuk pegawai internal Yayasan.
     */
    public function storePicketSwap(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        $targetUnit = $context['target_unit'];
        $targetEmpId = (int) ($context['target_employee_id'] ?? 0);

        if (! $targetUnit || ! $targetUnit->is_internal || ! $targetEmpId) {
            return redirect()->back()->with('error', 'Pengajuan tukar piket melalui halaman ini hanya tersedia untuk unit internal Yayasan.');
        }

        $validated = $request->validate([
            'requested_date' => 'required|date',
            'target_employee_id' => 'required|integer|different:' . $targetEmpId,
            'target_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
        ], [
            'requested_date.required' => 'Tanggal jadwal piket Anda wajib diisi.',
            'target_employee_id.required' => 'Pilih rekan pengganti piket.',
            'target_date.required' => 'Tanggal pengganti wajib diisi.',
        ]);

        if ((int) $validated['target_employee_id'] === $targetEmpId) {
            return redirect()->back()->with('error', 'Tidak dapat mengajukan tukar piket ke diri sendiri.');
        }

        $targetEmp = CentralEmployee::where('school_unit_id', $targetUnit->id)
            ->findOrFail((int) $validated['target_employee_id']);

        CentralPicketSwap::create([
            'school_unit_id' => $targetUnit->id,
            'requester_id' => $targetEmpId,
            'requested_date' => $validated['requested_date'],
            'target_employee_id' => $targetEmp->id,
            'target_date' => $validated['target_date'],
            'status' => 'pending',
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
        ]);

        $this->unitService->flushPicketCache();

        return redirect()->route('pimpinan.pickets')
            ->with('success', 'Permohonan tukar piket berhasil dikirim ke ' . $targetEmp->full_name . '.');
    }

    /**
     * Setujui / tolak permintaan tukar piket masuk oleh pegawai pengganti (Yayasan).
     */
    public function respondPicketSwap(Request $request, CentralPicketSwap $swap)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        $targetUnit = $context['target_unit'];
        $targetEmpId = (int) ($context['target_employee_id'] ?? 0);

        if (! $targetUnit || ! $targetUnit->is_internal || (int) $swap->school_unit_id !== (int) $targetUnit->id) {
            abort(403);
        }

        $validated = $request->validate([
            'decision' => 'required|in:accept,reject,cancel',
        ]);

        if ($validated['decision'] === 'accept') {
            if ((int) $swap->target_employee_id !== $targetEmpId || $swap->status !== 'pending') {
                return redirect()->back()->with('error', 'Anda tidak berhak menyetujui permohonan ini.');
            }
            $swap->update(['status' => 'approved_by_target']);
            $this->unitService->flushPicketCache();

            return redirect()->route('pimpinan.pickets')
                ->with('success', 'Permohonan tukar piket diterima. Menunggu persetujuan akhir HRD.');
        }

        $isParticipant = (int) $swap->target_employee_id === $targetEmpId || (int) $swap->requester_id === $targetEmpId;
        if (! $isParticipant || ! in_array($swap->status, ['pending', 'approved_by_target'], true)) {
            return redirect()->back()->with('error', 'Permohonan ini tidak dapat dibatalkan/ditolak.');
        }

        $swap->update(['status' => 'rejected']);
        $this->unitService->flushPicketCache();

        return redirect()->route('pimpinan.pickets')
            ->with('success', 'Permohonan tukar piket telah dibatalkan/ditolak.');
    }

    /**
     * Catat Check-In atau Check-Out via Aplikasi (maksimal 1x Check-In dan 1x Check-Out per hari).
     */
    public function checkInOut(Request $request)
    {
        $validated = $request->validate([
            'check_type' => 'required|in:in,out',
            'notes' => 'nullable|string|max:255',
        ]);

        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['employee']) {
            return redirect()->back()->with('error', 'Akun Anda belum ditautkan ke data pegawai di unit YAYASAN / Unit Sekolah. Silakan hubungi Admin/HRD.');
        }

        $emp = $context['prepared_employee'];
        $targetUnitId = $context['target_unit_id'];
        $targetEmpId = $context['target_employee_id'];
        $now = Carbon::now('Asia/Jakarta');
        $todayLogs = $this->queryTodayLogs($emp, $now->format('Y-m-d'));
        $todayBonusSummary = $this->resolveTodayBonusSummary($emp, $now);
        $state = $this->resolveTodayAttendanceState($todayLogs, $todayBonusSummary, $emp);

        if (! $state['allow_app_attendance']) {
            return redirect()->route('pimpinan.dashboard')
                ->with('error', 'Absensi melalui aplikasi dinonaktifkan oleh HRD untuk akun Anda. Silakan gunakan mesin absensi.');
        }

        if ($validated['check_type'] === 'in' && ! $state['allow_app_checkin']) {
            return redirect()->route('pimpinan.dashboard')
                ->with('error', 'Check-In melalui aplikasi tidak diizinkan oleh HRD untuk akun Anda.');
        }

        if ($validated['check_type'] === 'out' && ! $state['allow_app_checkout']) {
            return redirect()->route('pimpinan.dashboard')
                ->with('error', 'Check-Out melalui aplikasi tidak diizinkan oleh HRD untuk akun Anda.');
        }

        if ($validated['check_type'] === 'in' && $state['has_checked_in']) {
            return redirect()->route('pimpinan.dashboard')
                ->with('error', 'Anda sudah melakukan Check-In hari ini pada pukul ' . ($state['check_in_time'] ?? '-') . ' WIB.');
        }

        if ($validated['check_type'] === 'out' && ! $state['has_checked_in']) {
            return redirect()->route('pimpinan.dashboard')
                ->with('error', 'Silakan lakukan Check-In terlebih dahulu sebelum Check-Out.');
        }

        if ($validated['check_type'] === 'out' && $state['has_checked_out']) {
            return redirect()->route('pimpinan.dashboard')
                ->with('error', 'Anda sudah melakukan Check-Out hari ini pada pukul ' . ($state['check_out_time'] ?? '-') . ' WIB.');
        }

        $uid = ! empty($emp['zkteco_uid'])
            ? (string) $emp['zkteco_uid']
            : 'APP-' . $targetUnitId . '-' . $targetEmpId;

        AttendanceLog::create([
            'uid' => $uid,
            'zkteco_device_id' => null,
            'source' => 'app',
            'school_unit_id' => $targetUnitId,
            'employee_id' => $targetEmpId,
            'user_id' => $user->id,
            'check_type' => $validated['check_type'],
            'notes' => $validated['notes'] ?? null,
            'local_name' => $emp['name'] ?? $user->name,
            'timestamp' => $now->format('Y-m-d H:i:s'),
            'state' => $validated['check_type'] === 'in' ? 0 : 1,
            'type' => 0,
        ]);

        $label = $validated['check_type'] === 'in' ? 'Check-In' : 'Check-Out';

        return redirect()->route('pimpinan.dashboard')
            ->with('success', "{$label} via aplikasi berhasil dicatat pada pukul " . $now->format('H:i:s') . ' WIB.');
    }

    protected function resolveTodayBonusSummary(array $preparedEmp, Carbon $date): ?array
    {
        $bonusController = app(AttendanceBonusReportController::class);
        $cutoffDate = (int) Setting::get('payroll_cutoff_date', 25);
        $reports = $bonusController->calculateBonusReportData(
            $date->copy()->startOfDay(),
            $date->copy()->endOfDay(),
            collect([$preparedEmp]),
            $cutoffDate
        );

        return $reports[0]['daily_details'][$date->format('Y-m-d')] ?? null;
    }

    /**
     * Tentukan status Check-In & Check-Out hari ini dari gabungan log aplikasi & tap mesin.
     */
    protected function resolveTodayAttendanceState($todayLogs, ?array $todayBonusSummary = null, ?array $preparedEmp = null): array
    {
        $logs = collect($todayLogs);
        $appIn = $logs->first(fn ($l) => $l->source === 'app' && $l->check_type === 'in');
        $appOut = $logs->filter(fn ($l) => $l->source === 'app' && $l->check_type === 'out')->last();
        $firstNonOut = $logs->first(fn ($l) => ! ($l->source === 'app' && $l->check_type === 'out'));
        $lastLog = $logs->last();

        $summaryIn = (! empty($todayBonusSummary['check_in']) && $todayBonusSummary['check_in'] !== '-')
            ? (string) $todayBonusSummary['check_in']
            : null;
        $summaryOut = (! empty($todayBonusSummary['check_out']) && $todayBonusSummary['check_out'] !== '-')
            ? (string) $todayBonusSummary['check_out']
            : null;

        $checkInTime = null;
        $checkInSource = null;
        if ($appIn) {
            $checkInTime = Carbon::parse($appIn->timestamp)->format('H:i');
            $checkInSource = 'APP';
        } elseif ($summaryIn) {
            $checkInTime = $summaryIn;
            $checkInSource = 'MESIN';
        } elseif ($firstNonOut) {
            $checkInTime = Carbon::parse($firstNonOut->timestamp)->format('H:i');
            $checkInSource = $firstNonOut->source === 'app' ? 'APP' : 'MESIN';
        }

        $hasCheckedIn = $checkInTime !== null;

        $checkOutTime = null;
        $checkOutSource = null;
        if ($appOut) {
            $checkOutTime = Carbon::parse($appOut->timestamp)->format('H:i');
            $checkOutSource = 'APP';
        } elseif ($summaryOut && $summaryOut !== $summaryIn) {
            $checkOutTime = $summaryOut;
            $checkOutSource = 'MESIN';
        } elseif ($hasCheckedIn && $firstNonOut && $lastLog && $lastLog->id !== $firstNonOut->id) {
            $diffMinutes = Carbon::parse($firstNonOut->timestamp)->diffInMinutes(Carbon::parse($lastLog->timestamp));
            if ($diffMinutes >= 10) {
                $checkOutTime = Carbon::parse($lastLog->timestamp)->format('H:i');
                $checkOutSource = $lastLog->source === 'app' ? 'APP' : 'MESIN';
            }
        }

        $hasCheckedOut = $hasCheckedIn && $checkOutTime !== null;
        $status = $hasCheckedOut ? 'completed' : ($hasCheckedIn ? 'checked_in' : 'not_checked_in');

        $allowMachine = $preparedEmp ? (bool) ($preparedEmp['allow_machine_attendance'] ?? true) : true;
        $allowApp = $preparedEmp ? (bool) ($preparedEmp['allow_app_attendance'] ?? true) : true;
        $allowAppCheckin = $allowApp && ($preparedEmp ? (bool) ($preparedEmp['allow_app_checkin'] ?? true) : true);
        $allowAppCheckout = $allowApp && ($preparedEmp ? (bool) ($preparedEmp['allow_app_checkout'] ?? true) : true);

        return [
            'status' => $status,
            'has_checked_in' => $hasCheckedIn,
            'has_checked_out' => $hasCheckedOut,
            'can_check_in' => ! $hasCheckedIn,
            'can_check_out' => $hasCheckedIn && ! $hasCheckedOut,
            'allow_machine_attendance' => $allowMachine,
            'allow_app_attendance' => $allowApp,
            'allow_app_checkin' => $allowAppCheckin,
            'allow_app_checkout' => $allowAppCheckout,
            'check_in_time' => $checkInTime,
            'check_in_source' => $checkInSource,
            'check_out_time' => $checkOutTime,
            'check_out_source' => $checkOutSource,
        ];
    }

    /**
     * Riwayat absensi & estimasi uang kehadiran periode berjalan.
     */
    public function history(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        $cutoffDate = (int) Setting::get('payroll_cutoff_date', 25);
        $month = $request->query('month');
        if (empty($month)) {
            $today = Carbon::now('Asia/Jakarta');
            $month = $today->day > $cutoffDate
                ? $today->copy()->startOfMonth()->addMonth()->format('Y-m')
                : $today->format('Y-m');
        }

        $monthCarbon = Carbon::parse($month . '-01');
        $endDate = $monthCarbon->copy()->setDay($cutoffDate)->endOfDay();
        $startDate = $monthCarbon->copy()->subMonth()->setDay($cutoffDate + 1)->startOfDay();

        $report = null;
        if ($context['employee']) {
            $bonusController = app(AttendanceBonusReportController::class);
            $reports = $bonusController->calculateBonusReportData(
                $startDate,
                $endDate,
                collect([$context['prepared_employee']]),
                $cutoffDate
            );
            $report = $reports[0] ?? null;
        }

        return mobile_view('pimpinan.history', [
            'user' => $user,
            'context' => $context,
            'month' => $month,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'cutoffDate' => $cutoffDate,
            'report' => $report,
        ]);
    }

    /**
     * Slip Gaji pribadi pimpinan sesuai unit aktif.
     */
    public function payslips(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        $payslips = collect();
        $periodNotes = [];
        $globalNote = Setting::get('payslip_global_note', '');

        if ($context['employee']) {
            $payslips = Payslip::with('schoolUnit')
                ->where('school_unit_id', $context['target_unit_id'])
                ->where('employee_id', $context['target_employee_id'])
                ->orderByDesc('period')
                ->get();

            foreach ($payslips->pluck('period')->unique() as $p) {
                $periodNotes[$p] = Setting::get("payslip_note_{$p}", '');
            }
        }

        return mobile_view('pimpinan.payslips', [
            'user' => $user,
            'context' => $context,
            'payslips' => $payslips,
            'globalNote' => $globalNote,
            'periodNotes' => $periodNotes,
        ]);
    }

    /**
     * Unduh / pratinjau file Slip Gaji milik pimpinan sendiri (mendukung semua unit yang tertaut).
     */
    public function downloadPayslip(Request $request, Payslip $payslip)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        $allowed = collect($context['available_contexts'] ?? [])->contains(function ($ctx) use ($payslip) {
            return (int) $ctx['unit_id'] === (int) $payslip->school_unit_id
                && (int) $ctx['employee_id'] === (int) $payslip->employee_id;
        });

        if (!$allowed) {
            abort(403, 'Anda tidak berhak mengakses slip gaji ini.');
        }

        $isAttachment = $request->query('type') === 'attachment';
        $relativePath = $isAttachment ? $payslip->attachment_path : $payslip->file_path;
        if (empty($relativePath) || !Storage::disk('public')->exists($relativePath)) {
            abort(404, 'Berkas slip gaji tidak ditemukan.');
        }

        $fullPath = Storage::disk('public')->path($relativePath);
        $downloadName = $isAttachment
            ? ($payslip->original_attachment_name ?: basename($relativePath))
            : ($payslip->original_filename ?: ('Slip_Gaji_' . $payslip->period . '.pdf'));

        if ($request->boolean('preview')) {
            return response()->file($fullPath, [
                'Content-Disposition' => 'inline; filename="' . addslashes($downloadName) . '"',
            ]);
        }

        return response()->download($fullPath, $downloadName);
    }

    /**
     * Daftar pengajuan izin/cuti pribadi + formulir pengajuan.
     */
    public function leaves()
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        $leaveRequests = collect();

        if ($context['employee']) {
            $leaveRequests = LeaveRequest::with('schoolUnit')
                ->where('school_unit_id', $context['target_unit_id'])
                ->where('employee_id', $context['target_employee_id'])
                ->orderBy('created_at', 'desc')
                ->get();
        }

        $targetUnit = $context['target_unit'];
        $leaveTypes = LeaveType::orderBy('id')
            ->get()
            ->filter(fn (LeaveType $lt) => ! $targetUnit || $lt->appliesToUnit($targetUnit))
            ->values();

        return mobile_view('pimpinan.leaves', [
            'user' => $user,
            'context' => $context,
            'leaveRequests' => $leaveRequests,
            'leaveTypes' => $leaveTypes,
        ]);
    }

    /**
     * Simpan pengajuan izin/cuti:
     * - Role 'pimpinan' (Direktur / Pimpinan Yayasan tertinggi): auto-approved.
     * - Role 'kepala_sekolah', 'waka', 'manajemen': status Pending (butuh persetujuan HRD).
     * - Jika ditautkan ke unit PAUD/SD/SMP, cerminkan ke SIM unit asalnya juga.
     */
    public function storeLeave(Request $request)
    {
        $validated = $request->validate([
            'leave_type_id' => 'required_without:type|nullable|integer|exists:leave_types,id',
            'type' => 'required_without:leave_type_id|nullable|string|max:120',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
            'attachment' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof \Illuminate\Http\UploadedFile) {
                        return;
                    }
                    $mime = strtolower((string) $value->getMimeType());
                    $ext = strtolower((string) ($value->getClientOriginalExtension() ?: $value->extension()));
                    $isImage = str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
                    if (! $isImage && $value->getSize() > 5 * 1024 * 1024) {
                        $fail('Ukuran file lampiran PDF maksimal 5MB.');
                    }
                },
            ],
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'attachment.mimes' => 'Lampiran hanya diperbolehkan PDF, JPG, PNG, atau WEBP.',
        ]);

        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['employee']) {
            return redirect()->back()->with('error', 'Akun belum terhubung dengan data pegawai. Hubungi HRD terlebih dahulu.');
        }

        $targetUnit = $context['target_unit'];
        $targetEmpId = $context['target_employee_id'];

        $selectedLeaveType = ! empty($validated['leave_type_id'])
            ? LeaveType::find((int) $validated['leave_type_id'])
            : (! empty($validated['type']) ? LeaveType::where('name', $validated['type'])->first() : null);

        $codeMap = ['Sakit' => 'S', 'Izin' => 'I', 'Cuti' => 'C', 'Dinas' => 'H'];
        $leaveTypeName = $selectedLeaveType?->name ?? ($validated['type'] ?? 'Izin');
        $statusCode = $selectedLeaveType?->status_code ?? ($codeMap[$leaveTypeName] ?? 'I');
        $getsPresenceBonus = $selectedLeaveType ? (bool) $selectedLeaveType->gets_presence_bonus : ($statusCode === 'H');
        $requiresAttendance = $selectedLeaveType ? (bool) $selectedLeaveType->requires_attendance : false;

        $isAutoApproved = $user->isTopPimpinan() || ($selectedLeaveType && ! $selectedLeaveType->requires_approval);
        $status = $isAutoApproved ? 'Approved' : 'Pending';
        $notes = $isAutoApproved
            ? ($user->isTopPimpinan() ? 'Disetujui otomatis oleh sistem (Role Pimpinan).' : 'Disetujui otomatis sesuai pengaturan tipe izin.')
            : null;

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $meta = app(\App\Services\FileOptimizerService::class)->optimizeAndStoreDocument(
                $request->file('attachment'),
                'leave-attachments',
                'leave'
            );
            $attachmentPath = $meta['path'];
        }
        $attachmentUrl = $attachmentPath ? asset('storage/' . $attachmentPath) : null;

        $targetContexts = collect($context['available_contexts'] ?? []);
        if ($targetContexts->isEmpty()) {
            $targetContexts = collect([[
                'unit_id' => $context['target_unit_id'],
                'unit_name' => $context['target_unit']?->name ?? 'UNIT',
                'employee_id' => $context['target_employee_id'],
            ]]);
        }

        $syncGroupKey = $targetContexts->count() > 1 ? ('grp_' . Str::uuid()) : null;
        $unitsById = SchoolUnit::where('is_active', true)->get()->keyBy('id');
        $syncedNames = [];

        foreach ($targetContexts as $ctx) {
            $uId = (int) $ctx['unit_id'];
            $eId = (int) $ctx['employee_id'];
            $unitObj = $unitsById->get($uId) ?? SchoolUnit::find($uId);
            if (!$unitObj || $eId <= 0) {
                continue;
            }

            $remoteLeaveId = null;
            if ($unitObj->isExternal()) {
                $remoteLeaveId = $this->leaveSyncService->pushCreateToUnit(
                    $unitObj,
                    $eId,
                    $leaveTypeName,
                    $statusCode,
                    $validated['start_date'],
                    $validated['end_date'],
                    $validated['reason'],
                    $status,
                    $notes,
                    $attachmentUrl
                );
            }

            LeaveRequest::create([
                'school_unit_id' => $uId,
                'remote_leave_id' => $remoteLeaveId,
                'sync_group_key' => $syncGroupKey,
                'employee_id' => $eId,
                'type' => $leaveTypeName,
                'status_code' => $statusCode,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'reason' => $validated['reason'],
                'attachment' => $attachmentPath,
                'status' => $status,
                'notes' => $notes,
                'gets_presence_bonus' => $getsPresenceBonus,
                'requires_attendance' => $requiresAttendance,
                'requires_approval' => ! $isAutoApproved,
            ]);

            $syncedNames[] = $unitObj->name;
        }

        $syncInfo = count($syncedNames) > 1 ? (' Tersinkron otomatis ke ' . implode(' & ', $syncedNames) . '.') : '';
        $msg = $isAutoApproved
            ? ('Pengajuan izin/cuti berhasil dikirim dan langsung disetujui otomatis.' . $syncInfo)
            : ('Pengajuan izin/cuti berhasil dikirim dan menunggu persetujuan HRD Pusat.' . $syncInfo);

        return redirect()->route('pimpinan.leaves')->with('success', $msg);
    }

    /**
     * Halaman Profil pribadi pimpinan (biodata kepegawaian).
     */
    public function profile()
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        return mobile_view('pimpinan.profile', [
            'user' => $user,
            'context' => $context,
        ]);
    }

    /**
     * Halaman form ubah biodata kepegawaian pribadi pimpinan.
     */
    public function editBiodata()
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['employee']) {
            return redirect()->route('pimpinan.profile')
                ->with('error', 'Akun Anda belum ditautkan ke data pegawai.');
        }

        return mobile_view('pimpinan.biodata', [
            'user' => $user,
            'context' => $context,
            'employee' => $context['employee'],
        ]);
    }

    /**
     * Simpan perubahan biodata kepegawaian pimpinan (pusat maupun tertaut unit).
     */
    public function updateBiodata(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['employee']) {
            return redirect()->route('pimpinan.profile')
                ->with('error', 'Akun Anda belum ditautkan ke data pegawai.');
        }

        $validated = $request->validate([
            'front_title' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'gender' => 'required|in:Male,Female,L,P',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'nik' => 'nullable|string|max:255',
            'niy' => 'nullable|string|max:255',
            'nuptk' => 'nullable|string|max:255',
            'last_education' => 'nullable|string|max:255',
            'major' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'email.email' => 'Format email tidak valid.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.max' => 'Ukuran foto tidak boleh lebih dari 2MB.',
        ]);

        $validated['gender'] = match (strtoupper((string) $validated['gender'])) {
            'L', 'MALE' => 'Male',
            'P', 'FEMALE' => 'Female',
            default => 'Male',
        };

        $central = $context['central_employee'];
        $targetUnit = $context['target_unit'];
        $targetEmpId = (int) $context['target_employee_id'];
        $emp = $context['employee'];

        if ($central && ! $central->isLinkedUnitEmployee()) {
            if ($request->hasFile('photo')) {
                if ($central->photo && Storage::disk('public')->exists($central->photo)) {
                    Storage::disk('public')->delete($central->photo);
                }
                $validated['photo'] = $request->file('photo')->store('central-employees/photos', 'public');
            } else {
                unset($validated['photo']);
            }

            $central->update($validated);
            Cache::forget('sd_employees_all');
            Cache::forget('hrd_employees_all');

            return redirect()->route('pimpinan.biodata.edit')
                ->with('success', 'Biodata kepegawaian berhasil diperbarui.');
        }

        if ($targetUnit && $targetUnit->isExternal() && $targetEmpId > 0) {
            $unitLower = strtolower($targetUnit->name);
            $unitCode = str_contains($unitLower, 'paud') ? 'paud' : (str_contains($unitLower, 'smp') ? 'smp' : 'sd');

            $apiData = array_merge([
                'employee_type_code' => $emp['employee_type']['code'] ?? 'management',
                'position' => $emp['position'] ?? null,
                'additional_position' => $emp['additional_position'] ?? null,
                'task_start_date' => $emp['task_start_date'] ?? null,
                'employment_status' => $emp['employment_status'] ?? null,
                'appointment_date' => $emp['appointment_date'] ?? null,
                'last_sk_date' => $emp['last_sk_date'] ?? null,
                'last_sk_number' => $emp['last_sk_number'] ?? null,
                'work_period' => $emp['work_period'] ?? null,
                'zkteco_uid' => $emp['zkteco_uid'] ?? null,
                'status' => $emp['status'] ?? 'Active',
                'unit' => $unitCode,
            ], collect($validated)->except(['photo'])->toArray());

            $req = Http::timeout(8)->withHeaders([
                'X-API-TOKEN' => $targetUnit->api_token,
                'Accept' => 'application/json',
            ]);

            if ($request->hasFile('photo')) {
                $req = $req->attach(
                    'photo',
                    file_get_contents($request->file('photo')->getRealPath()),
                    $request->file('photo')->getClientOriginalName()
                );
                $apiData['_method'] = 'PUT';
                $res = $req->post(rtrim($targetUnit->api_url, '/') . '/employees/' . $targetEmpId, $apiData);
            } else {
                $res = $req->put(rtrim($targetUnit->api_url, '/') . '/employees/' . $targetEmpId, $apiData);
            }

            if ($res->successful()) {
                Cache::forget('sd_employees_all');
                Cache::forget('hrd_employees_all');

                return redirect()->route('pimpinan.biodata.edit')
                    ->with('success', 'Biodata kepegawaian berhasil diperbarui.');
            }

            return redirect()->back()->withInput()
                ->withErrors(['api_error' => $res->json('message') ?? 'Gagal memperbarui biodata kepegawaian di unit.']);
        }

        return redirect()->back()->with('error', 'Data pegawai tidak mendukung pembaruan langsung.');
    }

    /**
     * Unggah cepat foto profil pegawai dari kartu Digital ID di halaman Profil.
     */
    public function updatePhoto(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['employee']) {
            return redirect()->back()->with('error', 'Akun Anda belum ditautkan ke data pegawai.');
        }

        $request->validate([
            'photo' => 'required|image|max:2048',
        ], [
            'photo.required' => 'Silakan pilih file foto terlebih dahulu.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        $central = $context['central_employee'];
        $targetUnit = $context['target_unit'];
        $targetEmpId = (int) $context['target_employee_id'];
        $emp = $context['employee'];

        if ($central && ! $central->isLinkedUnitEmployee()) {
            if ($central->photo && Storage::disk('public')->exists($central->photo)) {
                Storage::disk('public')->delete($central->photo);
            }
            $photoPath = $request->file('photo')->store('central-employees/photos', 'public');
            $central->update(['photo' => $photoPath]);

            Cache::forget('sd_employees_all');
            Cache::forget('hrd_employees_all');

            return redirect()->route('pimpinan.profile')
                ->with('success', 'Foto profil berhasil diperbarui.');
        }

        if ($targetUnit && $targetUnit->isExternal() && $targetEmpId > 0) {
            $unitLower = strtolower($targetUnit->name);
            $unitCode = str_contains($unitLower, 'paud') ? 'paud' : (str_contains($unitLower, 'smp') ? 'smp' : 'sd');

            $apiData = [
                '_method' => 'PUT',
                'name' => $emp['raw_name'] ?? $emp['name'] ?? $user->name,
                'gender' => in_array(strtoupper((string) ($emp['gender'] ?? '')), ['P', 'FEMALE'], true) ? 'Female' : 'Male',
                'status' => $emp['status'] ?? 'Active',
                'employee_type_code' => $emp['employee_type']['code'] ?? 'management',
                'unit' => $unitCode,
            ];

            $res = Http::timeout(8)->withHeaders([
                'X-API-TOKEN' => $targetUnit->api_token,
                'Accept' => 'application/json',
            ])->attach(
                'photo',
                file_get_contents($request->file('photo')->getRealPath()),
                $request->file('photo')->getClientOriginalName()
            )->post(rtrim($targetUnit->api_url, '/') . '/employees/' . $targetEmpId, $apiData);

            if ($res->successful()) {
                Cache::forget('sd_employees_all');
                Cache::forget('hrd_employees_all');

                return redirect()->route('pimpinan.profile')
                    ->with('success', 'Foto profil berhasil diperbarui.');
            }

            return redirect()->back()->with('error', $res->json('message') ?? 'Gagal memperbarui foto profil di unit.');
        }

        return redirect()->back()->with('error', 'Data pegawai tidak mendukung unggah foto langsung.');
    }

    /**
     * Tandai seluruh notifikasi (izin & pengumuman) untuk akun pimpinan/yayasan sudah dibaca.
     */
    public function markNotificationsRead()
    {
        $user = auth()->user();
        $leaveIds = LeaveRequest::where('updated_at', '>=', now()->subDays(7))->pluck('id')->map(fn ($id) => 'L:' . $id)->all();
        $annIds = \App\Models\Announcement::where('is_active', true)->where('created_at', '>=', now()->subDays(14))->pluck('id')->map(fn ($id) => 'A:' . $id)->all();
        $key = 'lead_read_notifs_' . $user->id;
        $existing = Cache::get($key);
        if ($existing === null) {
            $raw = Setting::get($key);
            $existing = $raw ? json_decode($raw, true) : [];
        }
        $merged = array_values(array_unique(array_merge(is_array($existing) ? $existing : [], $leaveIds, $annIds)));
        Setting::set($key, json_encode(array_slice($merged, -100)));
        Cache::forever($key, array_slice($merged, -100));

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Halaman Dokumen Pegawai Portal Pimpinan (Ijazah PDF, SK per unit read-only, Lainnya PDF/Gambar).
     */
    public function documents(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        $activeTab = in_array($request->query('tab'), ['diploma', 'sk', 'other'], true)
            ? $request->query('tab')
            : 'diploma';

        $levels = CentralEmployeeDiploma::LEVELS;
        $diplomaMap = [];
        $skList = [];
        $otherList = [];

        if ($context['employee']) {
            $effUnitId = (int) $context['target_unit_id'];
            $effEmpId = (int) $context['target_employee_id'];
            $rawEmp = $context['employee'];
            $availableContexts = collect($context['available_contexts'] ?? []);
            $emailKey = ! empty($rawEmp['email']) ? strtolower(trim((string) $rawEmp['email'])) : strtolower(trim((string) $user->email));

            $hrdDocs = EmployeeDocument::where(function ($q) use ($availableContexts, $effUnitId, $effEmpId, $emailKey) {
                $q->where(fn ($p) => $p->where('school_unit_id', $effUnitId)->where('employee_id', $effEmpId));
                foreach ($availableContexts as $ctx) {
                    $q->orWhere(fn ($p) => $p->where('school_unit_id', (int) $ctx['unit_id'])->where('employee_id', (int) $ctx['employee_id']));
                }
                if ($emailKey) {
                    $q->orWhere('employee_email', $emailKey);
                }
            })->get();

            // 1) Diplomas (merged from unit + central + HRD employee_documents)
            foreach (($rawEmp['diplomas'] ?? []) as $rd) {
                $lvl = strtolower((string) ($rd['level'] ?? ''));
                if ($lvl) {
                    $diplomaMap[$lvl] = [
                        'source' => ! empty($rawEmp['is_central']) && empty($rawEmp['is_linked_unit_employee']) ? 'central_diploma' : 'unit_diploma',
                        'id' => (int) $rd['id'],
                        'unit_id' => $effUnitId,
                        'level' => $lvl,
                        'institution_name' => $rd['institution_name'] ?? null,
                        'graduation_year' => $rd['graduation_year'] ?? null,
                        'diploma_number' => $rd['diploma_number'] ?? null,
                        'original_filename' => $rd['original_filename'] ?? null,
                        'file_size' => $rd['file_size'] ?? null,
                    ];
                }
            }
            if ($context['central_employee'] && ! $context['central_employee']->isLinkedUnitEmployee()) {
                foreach ($context['central_employee']->diplomas as $cd) {
                    $diplomaMap[$cd->level] = [
                        'source' => 'central_diploma',
                        'id' => $cd->id,
                        'unit_id' => $effUnitId,
                        'level' => $cd->level,
                        'institution_name' => $cd->institution_name,
                        'graduation_year' => $cd->graduation_year,
                        'diploma_number' => $cd->diploma_number,
                        'original_filename' => $cd->original_filename,
                        'file_size' => $cd->file_size,
                    ];
                }
            }
            foreach ($hrdDocs->where('category', EmployeeDocument::CATEGORY_DIPLOMA) as $hd) {
                $lvl = strtolower((string) $hd->level);
                if (! $lvl) {
                    continue;
                }
                $diplomaMap[$lvl] = [
                    'source' => 'hrd_doc',
                    'id' => $hd->id,
                    'unit_id' => $hd->school_unit_id,
                    'level' => $lvl,
                    'institution_name' => $hd->title,
                    'graduation_year' => $hd->document_date ? $hd->document_date->format('Y') : null,
                    'diploma_number' => $hd->document_number,
                    'original_filename' => $hd->original_filename,
                    'file_size' => $hd->file_size,
                ];
            }

            // 2) SK strictly for ACTIVE unit + employee
            $skMap = [];
            foreach ($hrdDocs->where('category', EmployeeDocument::CATEGORY_SK)->where('school_unit_id', $effUnitId)->where('employee_id', $effEmpId) as $hd) {
                $key = $hd->sync_uuid ?: ('hrd-' . $hd->id);
                $skMap[$key] = [
                    'source' => 'hrd_doc',
                    'id' => $hd->id,
                    'sync_uuid' => $hd->sync_uuid,
                    'unit_id' => $hd->school_unit_id,
                    'title' => $hd->title,
                    'document_number' => $hd->document_number,
                    'document_date' => $hd->document_date?->format('Y-m-d'),
                    'notes' => $hd->notes,
                    'original_filename' => $hd->original_filename,
                    'mime_type' => $hd->mime_type,
                    'file_size' => $hd->file_size,
                ];
            }
            foreach (collect($rawEmp['employee_documents'] ?? [])->where('category', EmployeeDocument::CATEGORY_SK) as $ud) {
                $key = $ud['sync_uuid'] ?? ('unit-' . $ud['id']);
                if (! isset($skMap[$key])) {
                    $skMap[$key] = [
                        'source' => 'unit_doc',
                        'id' => $ud['id'],
                        'sync_uuid' => $ud['sync_uuid'] ?? null,
                        'unit_id' => $effUnitId,
                        'title' => $ud['title'],
                        'document_number' => $ud['document_number'] ?? null,
                        'document_date' => $ud['document_date'] ?? null,
                        'notes' => $ud['notes'] ?? null,
                        'original_filename' => $ud['original_filename'] ?? null,
                        'mime_type' => $ud['mime_type'] ?? 'application/pdf',
                        'file_size' => $ud['file_size'] ?? null,
                    ];
                }
            }
            $skList = array_values($skMap);

            // 3) Lainnya (shared across active user contexts)
            $otherMap = [];
            foreach ($hrdDocs->where('category', EmployeeDocument::CATEGORY_OTHER) as $hd) {
                $key = $hd->sync_uuid ?: ('hrd-' . $hd->id);
                $otherMap[$key] = [
                    'source' => 'hrd_doc',
                    'id' => $hd->id,
                    'sync_uuid' => $hd->sync_uuid,
                    'unit_id' => $hd->school_unit_id,
                    'title' => $hd->title,
                    'notes' => $hd->notes,
                    'original_filename' => $hd->original_filename,
                    'mime_type' => $hd->mime_type,
                    'file_size' => $hd->file_size,
                ];
            }
            foreach (collect($rawEmp['employee_documents'] ?? [])->where('category', EmployeeDocument::CATEGORY_OTHER) as $ud) {
                $key = $ud['sync_uuid'] ?? ('unit-' . $ud['id']);
                if (! isset($otherMap[$key])) {
                    $otherMap[$key] = [
                        'source' => 'unit_doc',
                        'id' => $ud['id'],
                        'sync_uuid' => $ud['sync_uuid'] ?? null,
                        'unit_id' => $effUnitId,
                        'title' => $ud['title'],
                        'notes' => $ud['notes'] ?? null,
                        'original_filename' => $ud['original_filename'] ?? null,
                        'mime_type' => $ud['mime_type'] ?? 'application/pdf',
                        'file_size' => $ud['file_size'] ?? null,
                    ];
                }
            }
            $otherList = array_values($otherMap);
        }

        return mobile_view('pimpinan.documents', [
            'user' => $user,
            'context' => $context,
            'activeTab' => $activeTab,
            'levels' => $levels,
            'diplomaMap' => collect($diplomaMap),
            'skList' => $skList,
            'otherList' => $otherList,
        ]);
    }

    public function storeDocument(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        if (! $context['employee'] || ! $context['target_unit']) {
            return redirect()->back()->with('error', 'Akun belum terhubung dengan data pegawai.');
        }

        $category = $request->input('category');
        if ($category === EmployeeDocument::CATEGORY_SK) {
            abort(403, 'Dokumen SK hanya dapat diunggah melalui admin HRD Pusat.');
        }

        $rules = [
            'category' => 'required|in:diploma,other',
            'level' => $category === 'diploma'
                ? ['required', \Illuminate\Validation\Rule::in(array_keys(CentralEmployeeDiploma::LEVELS))]
                : 'nullable|string',
            'title' => $category === 'diploma' ? 'nullable|string|max:255' : 'required|string|max:255',
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|string|max:10',
            'diploma_number' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:1000',
            'file' => $category === 'other'
                ? \App\Services\FileOptimizerService::otherDocumentFileRules(true)
                : 'required|file|mimes:pdf|mimetypes:application/pdf|max:10240',
        ];

        $validated = $request->validate($rules, [
            'title.required' => 'Judul dokumen wajib diisi.',
            'file.mimes' => $category === 'other' ? 'File harus berupa PDF atau Gambar (JPG/PNG/WebP).' : 'File Ijazah wajib berformat PDF.',
        ]);

        $meta = [
            'employee_email' => $context['employee']['email'] ?? $user->email,
            'level' => $validated['level'] ?? null,
            'title' => $category === 'diploma'
                ? (($validated['institution_name'] ?? null) ?: (CentralEmployeeDiploma::LEVELS[$validated['level']] ?? strtoupper((string) $validated['level'])))
                : ($validated['title'] ?? ''),
            'institution_name' => $validated['institution_name'] ?? null,
            'graduation_year' => $validated['graduation_year'] ?? null,
            'diploma_number' => $validated['diploma_number'] ?? null,
            'document_number' => $validated['diploma_number'] ?? null,
            'document_date' => (! empty($validated['graduation_year']) && preg_match('/^\d{4}$/', (string) $validated['graduation_year']))
                ? $validated['graduation_year'] . '-01-01'
                : null,
            'notes' => $validated['notes'] ?? null,
        ];

        $this->docSyncService->storeFromHrd(
            $context['target_unit'],
            (int) $context['target_employee_id'],
            $category,
            $meta,
            $request->file('file'),
            null,
            'hrd'
        );

        return redirect()->route('pimpinan.documents', ['tab' => $category])
            ->with('success', 'Dokumen berhasil diunggah dan disinkronkan.');
    }

    public function updateDocument(Request $request, EmployeeDocument $document)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        if ($document->category === EmployeeDocument::CATEGORY_SK) {
            abort(403, 'Dokumen SK hanya dapat dikelola oleh admin HRD Pusat.');
        }

        $owns = collect($context['available_contexts'] ?? [])->contains(function ($ctx) use ($document) {
            return (int) $ctx['unit_id'] === (int) $document->school_unit_id
                && (int) $ctx['employee_id'] === (int) $document->employee_id;
        });
        abort_unless($owns, 403, 'Anda tidak berhak mengubah dokumen ini.');

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'file' => \App\Services\FileOptimizerService::otherDocumentFileRules(false),
        ]);

        $unit = SchoolUnit::findOrFail($document->school_unit_id);
        $this->docSyncService->storeFromHrd(
            $unit,
            (int) $document->employee_id,
            $document->category,
            [
                'employee_email' => $document->employee_email,
                'level' => $document->level,
                'title' => $validated['title'],
                'notes' => $validated['notes'] ?? null,
            ],
            $request->file('file'),
            $document,
            'hrd'
        );

        return redirect()->route('pimpinan.documents', ['tab' => $document->category])
            ->with('success', 'Dokumen berhasil diperbarui dan disinkronkan.');
    }

    public function destroyDocument(Request $request, $id)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);
        $source = $request->input('source', 'hrd_doc');

        if ($source === 'central_diploma') {
            abort_if(! $context['central_employee'], 403);
            $diploma = CentralEmployeeDiploma::where('central_employee_id', $context['central_employee']->id)->findOrFail($id);
            if ($diploma->file_path && Storage::disk('public')->exists($diploma->file_path)) {
                Storage::disk('public')->delete($diploma->file_path);
            }
            EmployeeDocument::where('central_employee_id', $diploma->central_employee_id)
                ->where('category', EmployeeDocument::CATEGORY_DIPLOMA)
                ->where('level', $diploma->level)
                ->delete();
            $diploma->delete();
            $this->docSyncService->forgetCaches();
            return redirect()->route('pimpinan.documents', ['tab' => 'diploma'])->with('success', 'Ijazah PDF berhasil dihapus.');
        }

        if ($source === 'unit_diploma' || $source === 'unit_doc') {
            $unitId = (int) $request->input('unit_id');
            $empId = (int) ($context['target_employee_id'] ?? 0);
            $category = (string) $request->input('category', 'diploma');
            abort_if($category === 'sk', 403, 'Dokumen SK hanya dapat dihapus oleh admin HRD Pusat.');

            $owns = collect($context['available_contexts'] ?? [])->contains(fn ($c) => (int) $c['unit_id'] === $unitId);
            abort_unless($owns, 403);

            foreach ($this->docSyncService->resolveTargetContexts($unitId, $empId) as $ctx) {
                $u = SchoolUnit::find($ctx['unit_id']);
                if ($u && $u->isExternal()) {
                    $this->docSyncService->pushDeleteToUnit(
                        $u,
                        (int) $ctx['employee_id'],
                        $category,
                        $request->input('sync_uuid'),
                        $request->input('level')
                    );
                }
            }
            $this->docSyncService->forgetCaches();
            return redirect()->route('pimpinan.documents', ['tab' => $category])->with('success', 'Dokumen berhasil dihapus.');
        }

        $doc = EmployeeDocument::findOrFail($id);
        abort_if($doc->category === EmployeeDocument::CATEGORY_SK, 403, 'Dokumen SK hanya dapat dihapus oleh admin HRD Pusat.');

        $owns = collect($context['available_contexts'] ?? [])->contains(function ($ctx) use ($doc) {
            return (int) $ctx['unit_id'] === (int) $doc->school_unit_id
                && (int) $ctx['employee_id'] === (int) $doc->employee_id;
        });
        abort_unless($owns, 403);

        $cat = $doc->category;
        $this->docSyncService->deleteFromHrd($doc);

        return redirect()->route('pimpinan.documents', ['tab' => $cat])->with('success', 'Dokumen berhasil dihapus.');
    }

    public function downloadDocument(Request $request, $source, $unitId, $docId)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if ($source === 'hrd_doc') {
            $doc = EmployeeDocument::findOrFail($docId);
            $owns = collect($context['available_contexts'] ?? [])->contains(function ($ctx) use ($doc) {
                return (int) $ctx['unit_id'] === (int) $doc->school_unit_id
                    && (int) $ctx['employee_id'] === (int) $doc->employee_id;
            });
            abort_unless($owns, 403, 'Anda tidak berhak mengakses dokumen ini.');
        } else {
            $ownsUnit = collect($context['available_contexts'] ?? [])->contains(fn ($c) => (int) $c['unit_id'] === (int) $unitId);
            abort_unless($ownsUnit, 403, 'Anda tidak berhak mengakses dokumen ini.');
        }

        return app(EmployeeDocumentController::class)->download($request, $source, $unitId, $docId);
    }

    /**
     * Unggah ijazah PDF mandiri oleh pimpinan non-unit (CentralEmployee).
     */
    public function storeDiploma(Request $request)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['central_employee'] || $context['central_employee']->isLinkedUnitEmployee()) {
            return redirect()->back()->with('error', 'Unggah ijazah untuk pimpinan unit dilakukan langsung di halaman Profil SIM Unit asal.');
        }

        $central = $context['central_employee'];

        $validated = $request->validate([
            'level' => 'required|in:' . implode(',', array_keys(CentralEmployeeDiploma::LEVELS)),
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|string|max:10',
            'diploma_number' => 'nullable|string|max:255',
            'file' => 'required|file|mimes:pdf|mimetypes:application/pdf|max:5120',
        ], [
            'file.mimes' => 'File ijazah wajib berformat PDF.',
            'file.mimetypes' => 'File ijazah wajib berformat PDF.',
            'file.max' => 'Ukuran file ijazah maksimal 5 MB.',
        ]);

        $existing = CentralEmployeeDiploma::where('central_employee_id', $central->id)
            ->where('level', $validated['level'])
            ->first();

        if ($existing && $existing->file_path && Storage::disk('public')->exists($existing->file_path)) {
            Storage::disk('public')->delete($existing->file_path);
        }

        $file = $request->file('file');
        $path = $file->storeAs('central-diplomas/' . $central->id, $validated['level'] . '_' . time() . '.pdf', 'public');

        CentralEmployeeDiploma::updateOrCreate(
            ['central_employee_id' => $central->id, 'level' => $validated['level']],
            [
                'institution_name' => $validated['institution_name'] ?? null,
                'graduation_year' => $validated['graduation_year'] ?? null,
                'diploma_number' => $validated['diploma_number'] ?? null,
                'file_path' => $path,
                'original_filename' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'uploaded_at' => now(),
            ]
        );

        Cache::forget('sd_employees_all');
        Cache::forget('hrd_employees_all');

        return redirect()->route('pimpinan.profile')
            ->with('success', 'Ijazah PDF jenjang ' . strtoupper($validated['level']) . ' berhasil disimpan.');
    }

    /**
     * Download/Preview ijazah PDF milik pimpinan sendiri.
     */
    public function downloadDiploma(Request $request, $unitId, $diplomaId)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['employee'] || (int) $unitId !== (int) $context['target_unit_id']) {
            abort(403, 'Anda tidak berhak mengunduh berkas ijazah ini.');
        }

        return app(EmployeeController::class)->downloadDiploma($request, $unitId, $diplomaId);
    }

    /**
     * Hapus ijazah PDF milik CentralEmployee sendiri.
     */
    public function destroyDiploma($diplomaId)
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['central_employee'] || $context['central_employee']->isLinkedUnitEmployee()) {
            abort(403);
        }

        $diploma = CentralEmployeeDiploma::where('central_employee_id', $context['central_employee']->id)
            ->findOrFail($diplomaId);

        if ($diploma->file_path && Storage::disk('public')->exists($diploma->file_path)) {
            Storage::disk('public')->delete($diploma->file_path);
        }

        $diploma->delete();
        Cache::forget('sd_employees_all');
        Cache::forget('hrd_employees_all');

        return redirect()->route('pimpinan.profile')->with('success', 'Berkas ijazah PDF berhasil dihapus.');
    }

    /**
     * Resolve pegawai & unit efektif yang dimiliki user pimpinan saat ini (mendukung multi-unit switcher).
     */
    public function resolveEmployeeContext(User $user): array
    {
        $availableContexts = $this->leaveSyncService->resolveUserContexts($user);
        $primaryCentral = $user->central_employee_id
            ? CentralEmployee::with(['diplomas', 'schoolUnit', 'linkedSchoolUnit'])->find($user->central_employee_id)
            : null;

        if ($availableContexts->isNotEmpty()) {
            $requestedUnitId = (int) (request()->query('unit_id') ?? 0);
            if ($requestedUnitId > 0 && $availableContexts->contains(fn ($c) => (int) $c['unit_id'] === $requestedUnitId)) {
                session(['pimpinan_active_unit_id' => $requestedUnitId]);
            }

            $sessionUnitId = (int) session('pimpinan_active_unit_id', 0);
            $activeCtx = $sessionUnitId > 0
                ? $availableContexts->firstWhere('unit_id', $sessionUnitId)
                : null;

            if (!$activeCtx && $primaryCentral) {
                $defaultUnitId = $primaryCentral->isLinkedUnitEmployee()
                    ? (int) $primaryCentral->linked_school_unit_id
                    : (int) $primaryCentral->school_unit_id;
                $activeCtx = $availableContexts->firstWhere('unit_id', $defaultUnitId);
            }

            if (!$activeCtx && $user->linked_school_unit_id) {
                $activeCtx = $availableContexts->firstWhere('unit_id', (int) $user->linked_school_unit_id);
            }

            $activeCtx = $activeCtx ?: $availableContexts->first();
            $rawEmp = $activeCtx['raw_employee'];
            $targetUnit = SchoolUnit::find($activeCtx['unit_id']);
            $prepared = AttendanceEmployeeHelper::prepareCollection(collect([$rawEmp]), 'preserve')->first();

            $central = null;
            if (!empty($activeCtx['is_central'])) {
                $central = CentralEmployee::with(['diplomas', 'schoolUnit', 'linkedSchoolUnit'])->find($activeCtx['employee_id']);
            } elseif ($primaryCentral && $primaryCentral->isLinkedUnitEmployee()
                && (int) $primaryCentral->linked_school_unit_id === (int) $activeCtx['unit_id']
                && (int) $primaryCentral->linked_employee_id === (int) $activeCtx['employee_id']) {
                $central = $primaryCentral;
            }

            return [
                'employee' => $rawEmp,
                'prepared_employee' => $prepared,
                'central_employee' => $central,
                'target_unit' => $targetUnit,
                'target_unit_id' => (int) ($prepared['unit_id'] ?? $activeCtx['unit_id']),
                'target_employee_id' => (int) ($prepared['id'] ?? $activeCtx['employee_id']),
                'available_contexts' => $availableContexts,
            ];
        }

        return [
            'employee' => null,
            'prepared_employee' => null,
            'central_employee' => $primaryCentral,
            'target_unit' => null,
            'target_unit_id' => null,
            'target_employee_id' => null,
            'available_contexts' => collect(),
        ];
    }

    protected function resolveShiftForDate(int $unitId, int $empId, Carbon $date): ?array
    {
        $dateStr = $date->format('Y-m-d');
        $dayOfWeek = $date->dayOfWeek;

        $assignments = EmployeeWorkingShift::with(['workingShift.details'])
            ->where('school_unit_id', $unitId)
            ->where('employee_id', $empId)
            ->where('start_date', '<=', $dateStr)
            ->where(function ($q) use ($dateStr) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $dateStr);
            })
            ->get()
            ->sort(function ($a, $b) {
                $scoreA = ($a->roster_name !== null && $a->roster_name !== '') ? 3 : ($a->end_date !== null ? 2 : 1);
                $scoreB = ($b->roster_name !== null && $b->roster_name !== '') ? 3 : ($b->end_date !== null ? 2 : 1);
                return $scoreB <=> $scoreA ?: ($b->id <=> $a->id);
            });

        foreach ($assignments as $assignment) {
            $detail = $assignment->workingShift?->details?->where('day_of_week', $dayOfWeek)->first();
            if ($detail) {
                return [
                    'shift_name' => $assignment->workingShift->name ?? 'Reguler',
                    'is_off' => (bool) $detail->is_off,
                    'start_time' => $detail->start_time ? substr($detail->start_time, 0, 5) : null,
                    'end_time' => $detail->end_time ? substr($detail->end_time, 0, 5) : null,
                ];
            }
        }

        return null;
    }

    protected function queryTodayLogs(array $preparedEmp, string $dateStr)
    {
        return AttendanceEmployeeHelper::queryLogsForEmployees(
            collect([$preparedEmp]),
            $dateStr . ' 00:00:00',
            $dateStr . ' 23:59:59'
        );
    }

    protected function resolveTodayPicket(?SchoolUnit $unit, int $empId, Carbon $date): ?array
    {
        if (! $unit || $empId <= 0) {
            return null;
        }

        $picketData = $this->unitService->getUnitPicketManagementData($unit);

        return $this->resolveTodayPicketFromData($picketData, $empId, $date);
    }

    protected function resolveTodayPicketFromData(array $picketData, int $empId, Carbon $date): ?array
    {
        $dateStr = $date->format('Y-m-d');
        $dow = (int) $date->dayOfWeek;

        // Check approved swaps overriding today
        foreach ($picketData['swaps'] ?? [] as $sw) {
            if (($sw['status'] ?? 'approved') !== 'approved') {
                continue;
            }
            if ((int) ($sw['target_employee_id'] ?? 0) === $empId && substr((string) ($sw['target_date'] ?? ''), 0, 10) === $dateStr) {
                return [
                    'area_name' => 'Tukar Piket (' . ($sw['requester_name'] ?? 'Rekan') . ')',
                    'duty_hours' => '06:30 - 07:00',
                    'is_swap' => true,
                ];
            }
            if ((int) ($sw['requester_id'] ?? 0) === $empId && substr((string) ($sw['requested_date'] ?? ''), 0, 10) === $dateStr) {
                return null;
            }
        }

        foreach ($picketData['schedules'] ?? [] as $sched) {
            if ((int) ($sched['employee_id'] ?? 0) !== $empId || (int) ($sched['day_of_week'] ?? -1) !== $dow) {
                continue;
            }
            $sStart = ! empty($sched['start_date']) ? substr((string) $sched['start_date'], 0, 10) : null;
            $sEnd = ! empty($sched['end_date']) ? substr((string) $sched['end_date'], 0, 10) : null;
            if ((! $sStart || $dateStr >= $sStart) && (! $sEnd || $dateStr <= $sEnd)) {
                return [
                    'area_name' => $sched['picket_area_name'] ?? 'Area Piket',
                    'duty_hours' => $sched['duty_hours'] ?? '06:30 - 07:00',
                    'jobs' => $sched['picket_area_jobs'] ?? null,
                    'is_swap' => false,
                ];
            }
        }

        return null;
    }
}
