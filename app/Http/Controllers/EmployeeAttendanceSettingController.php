<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\SchoolUnit;
use App\Models\UnitAppAttendanceSetting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EmployeeAttendanceSettingController extends Controller
{
    private function ensureSuperAdmin(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak mengakses pengaturan absensi darurat.');
    }

    public function index()
    {
        $this->ensureSuperAdmin();
        $now = Carbon::now('Asia/Jakarta');
        $todayStart = $now->copy()->startOfDay()->format('Y-m-d H:i:s');
        $todayEnd = $now->copy()->endOfDay()->format('Y-m-d H:i:s');

        $units = SchoolUnit::external()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $settingsByUnit = UnitAppAttendanceSetting::with('updatedBy:id,name')
            ->whereIn('school_unit_id', $units->pluck('id'))
            ->get()
            ->keyBy('school_unit_id');

        $todayAppCounts = AttendanceLog::query()
            ->where('source', 'app')
            ->whereIn('school_unit_id', $units->pluck('id'))
            ->whereBetween('timestamp', [$todayStart, $todayEnd])
            ->selectRaw('school_unit_id, check_type, COUNT(*) as total')
            ->groupBy('school_unit_id', 'check_type')
            ->get()
            ->groupBy('school_unit_id');

        $unitCards = $units->map(function (SchoolUnit $unit) use ($settingsByUnit, $todayAppCounts, $now) {
            /** @var ?UnitAppAttendanceSetting $setting */
            $setting = $settingsByUnit->get($unit->id);
            $payload = $setting ? $setting->toApiPayload($now) : UnitAppAttendanceSetting::closedPayload();

            $unitLogs = $todayAppCounts->get($unit->id, collect());
            $todayIn = (int) ($unitLogs->firstWhere('check_type', 'in')->total ?? 0);
            $todayOut = (int) ($unitLogs->firstWhere('check_type', 'out')->total ?? 0);

            $defaultStart = $now->copy()->format('Y-m-d\TH:i');
            $defaultEnd = $now->copy()->addHour()->format('Y-m-d\TH:i');

            return [
                'unit' => $unit,
                'setting' => $setting,
                'payload' => $payload,
                'today_app_in' => $todayIn,
                'today_app_out' => $todayOut,
                'default_start' => $setting?->start_at?->copy()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?: $defaultStart,
                'default_end' => $setting?->end_at?->copy()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') ?: $defaultEnd,
                'updated_by_name' => $setting?->updatedBy?->name,
                'updated_at_human' => $setting?->updated_at?->copy()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ];
        });

        $recentAppLogs = AttendanceLog::with('schoolUnit:id,name,code')
            ->where('source', 'app')
            ->whereIn('school_unit_id', $units->pluck('id'))
            ->whereBetween('timestamp', [$todayStart, $todayEnd])
            ->orderByDesc('timestamp')
            ->limit(15)
            ->get();

        return mobile_view('employee-attendance-settings.index', [
            'unitCards' => $unitCards,
            'now' => $now,
            'modes' => UnitAppAttendanceSetting::MODES,
            'recentAppLogs' => $recentAppLogs,
        ]);
    }

    public function open(Request $request, SchoolUnit $schoolUnit)
    {
        $this->ensureSuperAdmin();
        $validated = $request->validate([
            'allowed_mode' => 'required|in:in,out,both',
            'window_mode' => 'required|in:duration,schedule',
            'duration_hours' => 'nullable|numeric|min:0.25|max:168|required_if:window_mode,duration',
            'start_at' => 'nullable|date|required_if:window_mode,schedule',
            'end_at' => 'nullable|date|after:start_at|required_if:window_mode,schedule',
            'notes' => 'nullable|string|max:255',
        ], [
            'allowed_mode.required' => 'Pilih jenis akses absensi (Check-In / Check-Out / Keduanya).',
            'duration_hours.required_if' => 'Masukkan durasi berapa jam akses absensi dibuka.',
            'duration_hours.min' => 'Durasi minimal 0,25 jam (15 menit).',
            'start_at.required_if' => 'Tanggal & jam mulai wajib diisi.',
            'end_at.required_if' => 'Tanggal & jam selesai wajib diisi.',
            'end_at.after' => 'Jam tutup harus lebih besar dari jam mulai.',
        ]);

        $now = Carbon::now('Asia/Jakarta');

        if ($validated['window_mode'] === UnitAppAttendanceSetting::WINDOW_DURATION) {
            $hours = (float) $validated['duration_hours'];
            $startAt = $now->copy();
            $endAt = $now->copy()->addMinutes((int) round($hours * 60));
        } else {
            $hours = null;
            $startAt = Carbon::parse($validated['start_at'], 'Asia/Jakarta');
            $endAt = Carbon::parse($validated['end_at'], 'Asia/Jakarta');
        }

        UnitAppAttendanceSetting::updateOrCreate(
            ['school_unit_id' => $schoolUnit->id],
            [
                'is_active' => true,
                'allowed_mode' => $validated['allowed_mode'],
                'window_mode' => $validated['window_mode'],
                'duration_hours' => $hours,
                'start_at' => $startAt->format('Y-m-d H:i:s'),
                'end_at' => $endAt->format('Y-m-d H:i:s'),
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'updated_by_user_id' => auth()->id(),
            ]
        );

        $modeLabel = UnitAppAttendanceSetting::MODES[$validated['allowed_mode']] ?? 'Check-In & Check-Out';
        $rangeText = $startAt->format('H:i') . ' – ' . $endAt->format('d M Y H:i') . ' WIB';

        return redirect()
            ->route('employee-attendance-settings.index')
            ->with('success', "Absensi aplikasi unit {$schoolUnit->name} dibuka ({$modeLabel}) pada {$rangeText}.");
    }

    public function close(SchoolUnit $schoolUnit)
    {
        $this->ensureSuperAdmin();
        $setting = UnitAppAttendanceSetting::firstOrNew(['school_unit_id' => $schoolUnit->id]);
        $setting->is_active = false;
        $setting->updated_by_user_id = auth()->id();
        if (! $setting->exists) {
            $setting->allowed_mode = UnitAppAttendanceSetting::MODE_BOTH;
            $setting->window_mode = UnitAppAttendanceSetting::WINDOW_DURATION;
        }
        $setting->save();

        return redirect()
            ->route('employee-attendance-settings.index')
            ->with('success', "Akses absensi aplikasi untuk unit {$schoolUnit->name} telah ditutup.");
    }
}
