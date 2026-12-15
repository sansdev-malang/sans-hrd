<?php

namespace App\Services;

use App\Models\SchoolUnit;
use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OnlineUserMonitorService
{
    /**
     * Ambil seluruh sesi aktif/online lintas unit (HRD/Yayasan + unit sekolah eksternal).
     */
    public function fetchOnlineSessions(int $minutes = 5, ?string $unitFilter = null, ?string $search = null, ?string $currentSessionId = null): array
    {
        $minutes = max(1, min(1440, $minutes));
        $now = Carbon::now('Asia/Jakarta');
        $nowTs = $now->timestamp;
        $cutoffTs = $nowTs - ($minutes * 60);

        $allSessions = [];
        $unitSummaries = [];

        // 1. Sesi lokal pada aplikasi pusat (HRD / Yayasan / Portal Pimpinan)
        $hrdRows = DB::table('sessions as s')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->leftJoin('central_employees as ce', 'ce.id', '=', 'u.central_employee_id')
            ->whereNotNull('s.user_id')
            ->where('s.last_activity', '>=', $cutoffTs)
            ->orderByDesc('s.last_activity')
            ->select([
                's.id as session_id',
                's.user_id',
                'u.name',
                'u.email',
                'u.role',
                'u.central_employee_id',
                'u.linked_employee_id',
                'ce.id as ce_id',
                'ce.status as ce_status',
                'ce.deleted_at as ce_deleted_at',
                's.ip_address',
                's.user_agent',
                's.last_activity',
            ])
            ->get();

        $hrdCount = 0;
        foreach ($hrdRows as $row) {
            $hasLink = ! empty($row->central_employee_id) || ! empty($row->linked_employee_id);
            $empExists = true;
            $empStatus = null;
            if (! empty($row->central_employee_id)) {
                $empExists = $row->ce_id !== null && $row->ce_deleted_at === null;
                $empStatus = $row->ce_status ? (string) $row->ce_status : null;
            }

            $item = $this->normalizeSessionRow(
                [
                    'session_id' => (string) $row->session_id,
                    'user_id' => (int) $row->user_id,
                    'name' => (string) $row->name,
                    'email' => (string) $row->email,
                    'role' => (string) ($row->role ?? ''),
                    'has_employee_link' => $hasLink,
                    'employee_exists' => $hasLink ? $empExists : false,
                    'employee_status' => $empStatus,
                    'employee_notes' => null,
                    'ip_address' => (string) ($row->ip_address ?? '-'),
                    'user_agent' => (string) ($row->user_agent ?? ''),
                    'last_activity' => (int) $row->last_activity,
                ],
                'hrd',
                'HRD / Yayasan',
                'HRD',
                $nowTs,
                $currentSessionId
            );
            $allSessions[] = $item;
            $hrdCount++;
        }

        $unitSummaries[] = [
            'unit_key' => 'hrd',
            'unit_name' => 'HRD / Yayasan',
            'unit_code' => 'YAYASAN',
            'ok' => true,
            'error' => null,
            'count' => $hrdCount,
        ];

        // 2. Sesi lintas unit sekolah eksternal (PAUD, SD, SMP) secara paralel
        $externalUnits = SchoolUnit::external()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($externalUnits->isNotEmpty()) {
            $responses = Http::pool(function (Pool $pool) use ($externalUnits, $minutes) {
                $reqs = [];
                foreach ($externalUnits as $unit) {
                    $url = rtrim((string) $unit->api_url, '/') . '/online-users';
                    $reqs[$unit->id] = $pool->as((string) $unit->id)
                        ->timeout(3.5)
                        ->withHeaders([
                            'X-API-TOKEN' => (string) $unit->api_token,
                            'Accept' => 'application/json',
                        ])
                        ->get($url, ['minutes' => $minutes]);
                }

                return $reqs;
            });

            foreach ($externalUnits as $unit) {
                $unitKey = 'unit_' . $unit->id;
                $unitCode = strtoupper((string) ($unit->code ?: $unit->name));
                $resp = $responses[(string) $unit->id] ?? null;

                if ($resp instanceof \Throwable) {
                    Log::warning("OnlineUserMonitor: unit {$unit->name} error: " . $resp->getMessage());
                    $unitSummaries[] = [
                        'unit_key' => $unitKey,
                        'unit_name' => $unit->name,
                        'unit_code' => $unitCode,
                        'ok' => false,
                        'error' => 'Unit tidak merespons (' . $resp->getMessage() . ')',
                        'count' => 0,
                    ];
                    continue;
                }

                if (! $resp || ! $resp->successful() || ! $resp->json('success')) {
                    $statusMsg = $resp ? ('HTTP ' . $resp->status()) : 'Tanpa respons';
                    $unitSummaries[] = [
                        'unit_key' => $unitKey,
                        'unit_name' => $unit->name,
                        'unit_code' => $unitCode,
                        'ok' => false,
                        'error' => "Gagal membaca sesi ({$statusMsg})",
                        'count' => 0,
                    ];
                    continue;
                }

                $unitRows = $resp->json('data') ?? [];
                $unitCount = 0;
                foreach ($unitRows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $allSessions[] = $this->normalizeSessionRow(
                        $row,
                        $unitKey,
                        $unit->name,
                        $unitCode,
                        $nowTs,
                        null
                    );
                    $unitCount++;
                }

                $unitSummaries[] = [
                    'unit_key' => $unitKey,
                    'unit_name' => $unit->name,
                    'unit_code' => $unitCode,
                    'ok' => true,
                    'error' => null,
                    'count' => $unitCount,
                ];
            }
        }

        // Hitung jumlah sesi & IP unik per akun (lintas device pada unit yang sama)
        $sessionPerUserUnit = [];
        $ipsPerUserUnit = [];
        foreach ($allSessions as $sess) {
            $uKey = $sess['unit_key'] . ':' . $sess['user_id'];
            $sessionPerUserUnit[$uKey] = ($sessionPerUserUnit[$uKey] ?? 0) + 1;
            $ipVal = trim((string) ($sess['ip_address'] ?? ''));
            if ($ipVal !== '' && $ipVal !== '-') {
                $ipsPerUserUnit[$uKey][$ipVal] = true;
            }
        }
        foreach ($allSessions as &$sess) {
            $uKey = $sess['unit_key'] . ':' . $sess['user_id'];
            $ipCount = count($ipsPerUserUnit[$uKey] ?? []);
            $flags = self::detectSessionAnomalies($sess, $ipCount);
            $sess['user_session_count'] = $sessionPerUserUnit[$uKey] ?? 1;
            $sess['user_ip_count'] = $ipCount;
            $sess['anomaly_flags'] = $flags;
            $sess['is_suspicious'] = count($flags) > 0;
        }
        unset($sess);

        $filtered = collect($allSessions);

        if ($unitFilter && $unitFilter !== 'all') {
            $filtered = $filtered->where('unit_key', $unitFilter);
        }

        if ($search !== null && trim($search) !== '') {
            $q = mb_strtolower(trim($search));
            $filtered = $filtered->filter(function ($s) use ($q) {
                return str_contains(mb_strtolower($s['name']), $q)
                    || str_contains(mb_strtolower($s['email']), $q)
                    || str_contains(mb_strtolower($s['role_label']), $q)
                    || str_contains(mb_strtolower($s['ip_address']), $q)
                    || str_contains(mb_strtolower($s['device_summary']), $q)
                    || str_contains(mb_strtolower($s['unit_name']), $q);
            });
        }

        $sorted = $filtered->sortByDesc('last_activity')->values();

        $uniqueAccounts = $sorted->map(fn ($s) => $s['unit_key'] . ':' . $s['user_id'])->unique()->count();
        $mobileCount = $sorted->whereIn('device_type', ['mobile', 'tablet'])->count();
        $desktopCount = $sorted->where('device_type', 'desktop')->count();
        $suspiciousCount = $sorted->where('is_suspicious', true)->count();

        return [
            'sessions' => $sorted->all(),
            'unitSummaries' => $unitSummaries,
            'stats' => [
                'total_sessions' => $sorted->count(),
                'unique_users' => $uniqueAccounts,
                'desktop_count' => $desktopCount,
                'mobile_count' => $mobileCount,
                'suspicious_count' => $suspiciousCount,
                'checked_at' => $now->format('H:i:s') . ' WIB',
            ],
        ];
    }

    /**
     * Keluarkan (Force Logout) sesi spesifik atau seluruh sesi user pada unit terkait.
     *
     * @return array{ok: bool, message: string, deleted_count?: int}
     */
    public function forceLogout(string $unitKey, string $sessionId = '', int $userId = 0, ?string $currentSessionId = null): array
    {
        $sessionId = trim($sessionId);

        if ($unitKey === 'hrd') {
            if ($sessionId !== '' && $currentSessionId !== null && hash_equals($currentSessionId, $sessionId)) {
                return [
                    'ok' => false,
                    'message' => 'Tidak dapat memutus sesi aktif yang sedang Anda gunakan saat ini.',
                ];
            }

            if ($sessionId !== '') {
                $deleted = DB::table('sessions')->where('id', $sessionId)->delete();
            } elseif ($userId > 0) {
                $query = DB::table('sessions')->where('user_id', $userId);
                if ($currentSessionId) {
                    $query->where('id', '!=', $currentSessionId);
                }
                $deleted = $query->delete();
            } else {
                return ['ok' => false, 'message' => 'Parameter sesi tidak valid.'];
            }

            return [
                'ok' => true,
                'deleted_count' => $deleted,
                'message' => $deleted > 0
                    ? "Berhasil memutus {$deleted} sesi aktif di HRD / Yayasan."
                    : 'Sesi sudah berakhir atau tidak ditemukan.',
            ];
        }

        if (str_starts_with($unitKey, 'unit_')) {
            $unitId = (int) substr($unitKey, 5);
            $unit = SchoolUnit::external()->find($unitId);
            if (! $unit) {
                return ['ok' => false, 'message' => 'Unit sekolah tidak ditemukan atau tidak aktif.'];
            }

            try {
                $url = rtrim((string) $unit->api_url, '/') . '/online-users/force-logout';
                $resp = Http::timeout(5.0)
                    ->withHeaders([
                        'X-API-TOKEN' => (string) $unit->api_token,
                        'Accept' => 'application/json',
                    ])
                    ->post($url, array_filter([
                        'session_id' => $sessionId !== '' ? $sessionId : null,
                        'user_id' => $userId > 0 ? $userId : null,
                    ], fn ($v) => $v !== null));

                if ($resp->successful() && $resp->json('success')) {
                    return [
                        'ok' => true,
                        'deleted_count' => (int) $resp->json('deleted_count', 0),
                        'message' => ($resp->json('message') ?: 'Berhasil mengeluarkan sesi.') . " ({$unit->name})",
                    ];
                }

                return [
                    'ok' => false,
                    'message' => $resp->json('message') ?: "Gagal memutus sesi pada unit {$unit->name} (HTTP {$resp->status()}).",
                ];
            } catch (\Throwable $e) {
                return [
                    'ok' => false,
                    'message' => "Gagal terhubung ke unit {$unit->name}: " . $e->getMessage(),
                ];
            }
        }

        return ['ok' => false, 'message' => 'Unit target tidak dikenali.'];
    }

    protected function normalizeSessionRow(
        array $row,
        string $unitKey,
        string $unitName,
        string $unitCode,
        int $nowTs,
        ?string $currentSessionId
    ): array {
        $lastTs = (int) ($row['last_activity'] ?? 0);
        $secondsAgo = max(0, $nowTs - $lastTs);
        $ua = (string) ($row['user_agent'] ?? '');
        $parsedUa = self::parseUserAgent($ua);
        $sessionId = (string) ($row['session_id'] ?? '');
        $role = (string) ($row['role'] ?? '');

        return [
            'session_id' => $sessionId,
            'user_id' => (int) ($row['user_id'] ?? 0),
            'name' => (string) ($row['name'] ?? 'Pengguna'),
            'email' => (string) ($row['email'] ?? '-'),
            'role' => $role,
            'role_label' => self::formatRoleLabel($role),
            'has_employee_link' => (bool) ($row['has_employee_link'] ?? false),
            'employee_exists' => (bool) ($row['employee_exists'] ?? false),
            'employee_status' => $row['employee_status'] ?? null,
            'employee_notes' => $row['employee_notes'] ?? null,
            'unit_key' => $unitKey,
            'unit_name' => $unitName,
            'unit_code' => $unitCode,
            'ip_address' => (string) ($row['ip_address'] ?? '-'),
            'user_agent' => $ua,
            'device_type' => $parsedUa['device_type'],
            'device_label' => $parsedUa['device_label'],
            'os' => $parsedUa['os'],
            'browser' => $parsedUa['browser'],
            'device_summary' => $parsedUa['summary'],
            'last_activity' => $lastTs,
            'last_activity_wib' => $lastTs > 0
                ? Carbon::createFromTimestamp($lastTs, 'Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB'
                : '-',
            'seconds_ago' => $secondsAgo,
            'last_seen_human' => self::formatSecondsAgo($secondsAgo),
            'is_live_online' => $secondsAgo <= 300,
            'is_current_session' => $currentSessionId !== null && $sessionId !== '' && hash_equals($currentSessionId, $sessionId),
        ];
    }

    public static function parseUserAgent(string $ua): array
    {
        if (trim($ua) === '') {
            return [
                'device_type' => 'unknown',
                'device_label' => 'Tidak Diketahui',
                'os' => '-',
                'browser' => '-',
                'summary' => 'Perangkat Tidak Diketahui',
            ];
        }

        // Device type
        $isTablet = preg_match('/iPad|Tablet|PlayBook|Silk/i', $ua) === 1
            || (preg_match('/Android/i', $ua) === 1 && preg_match('/Mobile/i', $ua) !== 1);
        $isMobile = ! $isTablet && preg_match('/Mobile|iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry/i', $ua) === 1;

        if ($isTablet) {
            $deviceType = 'tablet';
            $deviceLabel = 'Tablet';
        } elseif ($isMobile) {
            $deviceType = 'mobile';
            $deviceLabel = 'HP / Mobile';
        } elseif (preg_match('/Windows|Macintosh|Mac OS X|Linux|X11|CrOS/i', $ua) === 1) {
            $deviceType = 'desktop';
            $deviceLabel = 'Desktop / Laptop';
        } else {
            $deviceType = 'unknown';
            $deviceLabel = 'Perangkat Lain';
        }

        // OS detection
        $os = match (true) {
            preg_match('/iPhone/i', $ua) === 1 => 'iOS (iPhone)',
            preg_match('/iPad/i', $ua) === 1 => 'iPadOS',
            preg_match('/Android\s*([0-9\.]+)?/i', $ua, $m) === 1 => ! empty($m[1]) ? 'Android ' . $m[1] : 'Android',
            preg_match('/Windows NT 10\.0/i', $ua) === 1 => 'Windows 10/11',
            preg_match('/Windows NT 6\./i', $ua) === 1 => 'Windows',
            preg_match('/Mac OS X/i', $ua) === 1 => 'macOS',
            preg_match('/CrOS/i', $ua) === 1 => 'ChromeOS',
            preg_match('/Linux/i', $ua) === 1 => 'Linux',
            default => 'OS Lain',
        };

        // Browser detection
        $browser = match (true) {
            preg_match('/Edg(?:A|iOS)?\/([0-9\.]+)/i', $ua, $m) === 1 => 'Edge ' . explode('.', $m[1])[0],
            preg_match('/OPR\/([0-9\.]+)/i', $ua, $m) === 1 => 'Opera ' . explode('.', $m[1])[0],
            preg_match('/SamsungBrowser\/([0-9\.]+)/i', $ua, $m) === 1 => 'Samsung Browser ' . explode('.', $m[1])[0],
            preg_match('/Firefox\/([0-9\.]+)/i', $ua, $m) === 1 => 'Firefox ' . explode('.', $m[1])[0],
            preg_match('/CriOS\/([0-9\.]+)/i', $ua, $m) === 1 => 'Chrome iOS ' . explode('.', $m[1])[0],
            preg_match('/Chrome\/([0-9\.]+)/i', $ua, $m) === 1 => 'Chrome ' . explode('.', $m[1])[0],
            preg_match('/Safari\/([0-9\.]+)/i', $ua) === 1 && preg_match('/Version\/([0-9\.]+)/i', $ua, $vm) === 1 => 'Safari ' . explode('.', $vm[1])[0],
            preg_match('/Safari/i', $ua) === 1 => 'Safari',
            preg_match('/okhttp|Dalvik|CFNetwork/i', $ua) === 1 => 'App / Client',
            default => 'Browser Lain',
        };

        return [
            'device_type' => $deviceType,
            'device_label' => $deviceLabel,
            'os' => $os,
            'browser' => $browser,
            'summary' => "{$deviceLabel} • {$os} • {$browser}",
        ];
    }

    public static function formatRoleLabel(string $role): string
    {
        return match (strtolower(trim($role))) {
            'super_admin' => 'Super Admin',
            'hrd' => 'Admin HRD',
            'pimpinan' => 'Pimpinan Yayasan',
            'manajemen' => 'Manajemen Yayasan',
            'kepala_sekolah' => 'Kepala Sekolah',
            'waka' => 'Waka',
            'admin_paud' => 'Admin PAUD',
            'admin_sd' => 'Admin SD',
            'admin_smp' => 'Admin SMP',
            'employee' => 'Pegawai / Guru',
            '' => 'User',
            default => ucwords(str_replace('_', ' ', $role)),
        };
    }

    public static function formatSecondsAgo(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds <= 10 ? 'Baru saja' : "{$seconds} dtk lalu";
        }
        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return "{$minutes} mnt lalu";
        }
        $hours = intdiv($minutes, 60);
        $remMin = $minutes % 60;

        return $remMin > 0 ? "{$hours}j {$remMin}m lalu" : "{$hours} jam lalu";
    }

    /**
     * Deteksi indikasi akun asing / sesi mencurigakan secara otomatis.
     */
    public static function detectSessionAnomalies(array $sess, int $ipCount = 1): array
    {
        $flags = [];
        $role = strtolower(trim((string) ($sess['role'] ?? '')));
        $systemAdminRoles = ['super_admin', 'hrd', 'admin_paud', 'admin_sd', 'admin_smp'];
        $knownRoles = array_merge($systemAdminRoles, ['kepala_sekolah', 'waka', 'pimpinan', 'manajemen', 'employee']);

        if ($role === '' || ! in_array($role, $knownRoles, true)) {
            $flags[] = [
                'code' => 'unknown_role',
                'label' => 'Role Tidak Dikenal',
                'level' => 'high',
            ];
        }

        $hasLink = ! empty($sess['has_employee_link']);
        $empExists = ! empty($sess['employee_exists']);
        $empStatus = strtolower(trim((string) ($sess['employee_status'] ?? '')));
        $empNotes = trim((string) ($sess['employee_notes'] ?? ''));

        if ($hasLink) {
            if (! $empExists
                || in_array($empStatus, ['inactive', 'nonaktif', '0', 'false'], true)
                || str_starts_with($empNotes, '[Mutasi] Dipindahkan')) {
                $flags[] = [
                    'code' => 'inactive_employee',
                    'label' => 'Pegawai Nonaktif / Mutasi',
                    'level' => 'high',
                ];
            }
        } elseif (! in_array($role, $systemAdminRoles, true)) {
            $flags[] = [
                'code' => 'unlinked_account',
                'label' => 'Tanpa Profil Pegawai',
                'level' => 'high',
            ];
        }

        $ua = trim((string) ($sess['user_agent'] ?? ''));
        if ($ua === '' || preg_match('/\b(curl|wget|python-requests|python-urllib|aiohttp|postmanruntime|insomnia|headlesschrome|phantomjs|selenium|playwright|puppeteer|scrapy|bot|spider|crawler)\b/i', $ua) === 1) {
            $flags[] = [
                'code' => 'bot_user_agent',
                'label' => 'Bot / Klien Tidak Wajar',
                'level' => 'high',
            ];
        }

        if ($ipCount > 1) {
            $flags[] = [
                'code' => 'multi_ip',
                'label' => "Multi-IP ({$ipCount} IP)",
                'level' => 'medium',
            ];
        }

        return $flags;
    }
}
