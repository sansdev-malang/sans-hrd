<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\UnitAppAttendanceSetting;
use App\Support\AttendanceEmployeeHelper;
use Carbon\Carbon;

class AppAttendanceService
{
    /**
     * Bangun representasi pegawai minimal untuk pencocokan log mesin & app hari ini tanpa callback HTTP ke unit.
     */
    public function buildPreparedUnitEmployee(int $unitId, int $employeeId, ?string $zktecoUid = null, ?string $name = null): array
    {
        $cleanUid = $zktecoUid !== null && trim($zktecoUid) !== '' ? trim($zktecoUid) : null;

        return [
            'unit_id' => $unitId,
            'id' => $employeeId,
            'zkteco_uid' => $cleanUid,
            'effective_uid' => $cleanUid ?: ('APP-' . $unitId . '-' . $employeeId),
            'name' => $name ?: 'Pegawai Unit',
        ];
    }

    /**
     * Ambil seluruh log presensi hari ini (gabungan mesin ZKTeco & aplikasi) untuk satu pegawai unit.
     */
    public function queryTodayLogs(array $preparedEmp, string $dateStr)
    {
        return AttendanceEmployeeHelper::queryLogsForEmployees(
            collect([$preparedEmp]),
            $dateStr . ' 00:00:00',
            $dateStr . ' 23:59:59'
        );
    }

    /**
     * Hitung status Check-In & Check-Out hari ini dari gabungan log aplikasi & mesin fisik.
     */
    public function resolveTodayAttendanceState($todayLogs, ?array $todayBonusSummary = null): array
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
     * Status lengkap jendela absensi darurat unit + status presensi pegawai hari ini.
     */
    public function getUnitEmployeeStatus(int $unitId, int $employeeId, ?string $zktecoUid = null, ?string $name = null, ?Carbon $now = null): array
    {
        $now = ($now ? $now->copy() : Carbon::now('Asia/Jakarta'))->timezone('Asia/Jakarta');
        $setting = UnitAppAttendanceSetting::where('school_unit_id', $unitId)->first();
        $window = $setting ? $setting->toApiPayload($now) : UnitAppAttendanceSetting::closedPayload();

        $preparedEmp = $this->buildPreparedUnitEmployee($unitId, $employeeId, $zktecoUid, $name);
        $todayLogs = $this->queryTodayLogs($preparedEmp, $now->format('Y-m-d'));
        $state = $this->resolveTodayAttendanceState($todayLogs);

        // Semua pegawai aktif di unit diizinkan saat jendela darurat unit terbuka (abaikan blokir per-pegawai)
        $state['allow_checkin_now'] = $window['allow_checkin'] && $state['can_check_in'];
        $state['allow_checkout_now'] = $window['allow_checkout'] && $state['can_check_out'];

        return [
            'window' => $window,
            'attendance' => $state,
        ];
    }

    /**
     * Catat Check-In / Check-Out pegawai unit melalui aplikasi saat jendela unit terbuka.
     *
     * @return array{ok: bool, http_status: int, message: string, log?: AttendanceLog, data?: array}
     */
    public function recordUnitEmployeeCheckInOut(
        int $unitId,
        int $employeeId,
        string $checkType,
        ?string $zktecoUid = null,
        ?string $employeeName = null,
        ?string $employeeNotes = null,
        ?Carbon $now = null
    ): array {
        $now = ($now ? $now->copy() : Carbon::now('Asia/Jakarta'))->timezone('Asia/Jakarta');
        $setting = UnitAppAttendanceSetting::where('school_unit_id', $unitId)->first();

        if (! $setting || ! $setting->isCurrentlyOpen($now)) {
            return [
                'ok' => false,
                'http_status' => 403,
                'message' => 'Akses absensi melalui aplikasi untuk unit ini sedang ditutup.',
            ];
        }

        if ($checkType === 'in' && ! $setting->allowCheckin($now)) {
            return [
                'ok' => false,
                'http_status' => 403,
                'message' => 'Saat ini HRD hanya membuka akses Check-Out (Pulang) untuk unit ini.',
            ];
        }

        if ($checkType === 'out' && ! $setting->allowCheckout($now)) {
            return [
                'ok' => false,
                'http_status' => 403,
                'message' => 'Saat ini HRD hanya membuka akses Check-In (Masuk) untuk unit ini.',
            ];
        }

        $preparedEmp = $this->buildPreparedUnitEmployee($unitId, $employeeId, $zktecoUid, $employeeName);
        $todayLogs = $this->queryTodayLogs($preparedEmp, $now->format('Y-m-d'));
        $state = $this->resolveTodayAttendanceState($todayLogs);

        if ($checkType === 'in' && $state['has_checked_in']) {
            return [
                'ok' => false,
                'http_status' => 422,
                'message' => 'Anda sudah melakukan Check-In hari ini pada pukul ' . ($state['check_in_time'] ?? '-') . ' WIB.',
            ];
        }

        if ($checkType === 'out' && ! $state['has_checked_in']) {
            return [
                'ok' => false,
                'http_status' => 422,
                'message' => 'Anda belum Check-In hari ini. Check-Out hanya bisa dilakukan setelah Check-In.',
            ];
        }

        if ($checkType === 'out' && $state['has_checked_out']) {
            return [
                'ok' => false,
                'http_status' => 422,
                'message' => 'Anda sudah melakukan Check-Out hari ini pada pukul ' . ($state['check_out_time'] ?? '-') . ' WIB.',
            ];
        }

        $uid = $preparedEmp['effective_uid'];
        $cleanNote = trim((string) $employeeNotes);
        $windowNote = trim((string) $setting->notes);
        $finalNote = $cleanNote !== ''
            ? ($windowNote !== '' ? "{$cleanNote} ({$windowNote})" : $cleanNote)
            : ($windowNote !== '' ? "Absen aplikasi unit: {$windowNote}" : 'Absen aplikasi unit (darurat)');

        $log = AttendanceLog::create([
            'uid' => $uid,
            'zkteco_device_id' => null,
            'source' => 'app',
            'school_unit_id' => $unitId,
            'employee_id' => $employeeId,
            'user_id' => null,
            'check_type' => $checkType,
            'notes' => mb_substr($finalNote, 0, 255),
            'local_name' => $employeeName ?: 'Pegawai Unit',
            'timestamp' => $now->format('Y-m-d H:i:s'),
            'state' => $checkType === 'in' ? 0 : 1,
            'type' => 0,
        ]);

        $label = $checkType === 'in' ? 'Check-In' : 'Check-Out';
        $freshStatus = $this->getUnitEmployeeStatus($unitId, $employeeId, $zktecoUid, $employeeName, $now);

        return [
            'ok' => true,
            'http_status' => 200,
            'message' => "{$label} berhasil dicatat pada pukul " . $now->format('H:i:s') . ' WIB.',
            'log' => $log,
            'data' => $freshStatus,
        ];
    }
}
