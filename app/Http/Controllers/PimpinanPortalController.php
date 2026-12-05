<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\CentralEmployee;
use App\Models\CentralEmployeeDiploma;
use App\Models\EmployeeWorkingShift;
use App\Models\LeaveRequest;
use App\Models\SchoolUnit;
use App\Models\Setting;
use App\Models\User;
use App\Services\SchoolUnitService;
use App\Support\AttendanceEmployeeHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PimpinanPortalController extends Controller
{
    public function __construct(
        protected SchoolUnitService $unitService
    ) {}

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
        $todayLogs = collect();
        $todayBonusSummary = null;
        $attendanceState = $this->resolveTodayAttendanceState($todayLogs, null);

        if ($context['employee']) {
            $targetUnitId = $context['target_unit_id'];
            $targetEmpId = $context['target_employee_id'];
            $preparedEmp = $context['prepared_employee'];

            $todayShift = $this->resolveShiftForDate($targetUnitId, $targetEmpId, $today);
            $todayLogs = $this->queryTodayLogs($preparedEmp, $todayStr);
            $todayBonusSummary = $this->resolveTodayBonusSummary($preparedEmp, $today);
            $attendanceState = $this->resolveTodayAttendanceState($todayLogs, $todayBonusSummary);
        }

        return mobile_view('pimpinan.dashboard', [
            'user' => $user,
            'context' => $context,
            'today' => $today,
            'todayShift' => $todayShift,
            'todayLogs' => $todayLogs,
            'todayBonusSummary' => $todayBonusSummary,
            'attendanceState' => $attendanceState,
        ]);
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
        $state = $this->resolveTodayAttendanceState($todayLogs, $todayBonusSummary);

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
    protected function resolveTodayAttendanceState($todayLogs, ?array $todayBonusSummary = null): array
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

        return [
            'status' => $status,
            'has_checked_in' => $hasCheckedIn,
            'has_checked_out' => $hasCheckedOut,
            'can_check_in' => ! $hasCheckedIn,
            'can_check_out' => $hasCheckedIn && ! $hasCheckedOut,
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

        return mobile_view('pimpinan.leaves', [
            'user' => $user,
            'context' => $context,
            'leaveRequests' => $leaveRequests,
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
            'type' => 'required|in:Sakit,Izin,Cuti,Dinas',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'attachment.mimes' => 'Lampiran hanya diperbolehkan PDF, JPG, atau PNG (maks 5MB).',
        ]);

        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        if (! $context['employee']) {
            return redirect()->back()->with('error', 'Akun belum terhubung dengan data pegawai. Hubungi HRD terlebih dahulu.');
        }

        $targetUnit = $context['target_unit'];
        $targetEmpId = $context['target_employee_id'];

        $codeMap = ['Sakit' => 'S', 'Izin' => 'I', 'Cuti' => 'C', 'Dinas' => 'H'];
        $statusCode = $codeMap[$validated['type']] ?? 'I';
        $getsPresenceBonus = $statusCode === 'H';

        $isAutoApproved = $user->isTopPimpinan();
        $status = $isAutoApproved ? 'Approved' : 'Pending';
        $notes = $isAutoApproved ? 'Disetujui otomatis oleh sistem (Role Pimpinan).' : null;

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave-attachments', 'public');
        }

        $remoteLeaveId = null;
        if ($targetUnit && $targetUnit->isExternal()) {
            try {
                $response = Http::timeout(5)->withHeaders([
                    'X-API-TOKEN' => $targetUnit->api_token,
                    'Accept' => 'application/json',
                ])->post(rtrim($targetUnit->api_url, '/') . '/leave-requests/from-hrd', [
                    'employee_id' => $targetEmpId,
                    'type' => $validated['type'],
                    'status_code' => $statusCode,
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'reason' => $validated['reason'],
                    'status' => $status,
                    'notes' => $notes,
                    'attachment_url' => $attachmentPath ? asset('storage/' . $attachmentPath) : null,
                ]);

                if ($response->successful()) {
                    $remoteLeaveId = $response->json('leave_id');
                } else {
                    Log::warning("Gagal mengirim pengajuan cuti pimpinan ke SIM Unit {$targetUnit->name}: " . $response->body());
                }
            } catch (\Exception $e) {
                Log::error("Error mirror pengajuan cuti ke unit {$targetUnit->name}: " . $e->getMessage());
            }
        }

        LeaveRequest::create([
            'school_unit_id' => $targetUnit->id,
            'remote_leave_id' => $remoteLeaveId,
            'employee_id' => $targetEmpId,
            'type' => $validated['type'],
            'status_code' => $statusCode,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => $validated['reason'],
            'attachment' => $attachmentPath,
            'status' => $status,
            'notes' => $notes,
            'gets_presence_bonus' => $getsPresenceBonus,
            'requires_attendance' => false,
            'requires_approval' => ! $isAutoApproved,
        ]);

        $msg = $isAutoApproved
            ? 'Pengajuan izin/cuti berhasil dikirim dan langsung disetujui otomatis.'
            : 'Pengajuan izin/cuti berhasil dikirim dan menunggu persetujuan HRD Pusat.';

        return redirect()->route('pimpinan.leaves')->with('success', $msg);
    }

    /**
     * Halaman Profil & Ijazah PDF pribadi pimpinan.
     */
    public function profile()
    {
        $user = auth()->user();
        $context = $this->resolveEmployeeContext($user);

        return mobile_view('pimpinan.profile', [
            'user' => $user,
            'context' => $context,
            'levels' => CentralEmployeeDiploma::LEVELS,
        ]);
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
     * Resolve pegawai & unit efektif yang dimiliki user pimpinan saat ini.
     */
    public function resolveEmployeeContext(User $user): array
    {
        $central = null;
        $rawEmp = null;
        $targetUnit = null;

        if ($user->central_employee_id) {
            $central = CentralEmployee::with(['diplomas', 'schoolUnit', 'linkedSchoolUnit'])->find($user->central_employee_id);
            if ($central) {
                if ($central->isLinkedUnitEmployee()) {
                    $targetUnit = $central->linkedSchoolUnit;
                    $unitEmps = $this->unitService->getUnitEmployees($central->linked_school_unit_id);
                    $linkedData = collect($unitEmps)->firstWhere('id', (int) $central->linked_employee_id);
                    $rawEmp = $central->toHrdArray($central->schoolUnit, $linkedData);
                } else {
                    $targetUnit = $central->schoolUnit;
                    $rawEmp = $central->toHrdArray($central->schoolUnit);
                }
            }
        }

        if (! $rawEmp && $user->linked_school_unit_id && $user->linked_employee_id) {
            $targetUnit = SchoolUnit::find($user->linked_school_unit_id);
            if ($targetUnit) {
                $unitEmps = $this->unitService->getUnitEmployees($targetUnit->id);
                $rawEmp = collect($unitEmps)->firstWhere('id', (int) $user->linked_employee_id);
            }
        }

        if (! $rawEmp && $user->email) {
            $all = collect($this->unitService->getAllEmployees());
            $match = $all->first(function ($e) use ($user) {
                return ! empty($e['email']) && strcasecmp(trim($e['email']), trim($user->email)) === 0;
            });
            if ($match) {
                $rawEmp = $match;
                if (! empty($match['is_central']) && ! empty($match['id'])) {
                    $central = CentralEmployee::with(['diplomas', 'schoolUnit', 'linkedSchoolUnit'])->find($match['id']);
                }
            }
        }

        if (! $rawEmp) {
            return [
                'employee' => null,
                'prepared_employee' => null,
                'central_employee' => $central,
                'target_unit' => null,
                'target_unit_id' => null,
                'target_employee_id' => null,
            ];
        }

        $prepared = AttendanceEmployeeHelper::prepareCollection(collect([$rawEmp]), 'preserve')->first();
        if (! $targetUnit && ! empty($prepared['unit_id'])) {
            $targetUnit = SchoolUnit::find($prepared['unit_id']);
        }

        return [
            'employee' => $rawEmp,
            'prepared_employee' => $prepared,
            'central_employee' => $central,
            'target_unit' => $targetUnit,
            'target_unit_id' => (int) ($prepared['unit_id'] ?? 0),
            'target_employee_id' => (int) ($prepared['id'] ?? 0),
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
}
