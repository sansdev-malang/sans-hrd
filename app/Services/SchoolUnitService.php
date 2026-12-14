<?php

namespace App\Services;

use App\Models\CentralEmployee;
use App\Models\CentralPicketArea;
use App\Models\CentralPicketSchedule;
use App\Models\CentralPicketSwap;
use App\Models\EmployeeAttendanceSetting;
use App\Models\SchoolUnit;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SchoolUnitService
{
    /**
     * Tentukan apakah pegawai unit merupakan bagian dari Pimpinan (Kepsek, Waka, Manajemen).
     */
    public static function isLeadershipEmployee(array $emp): bool
    {
        $typeCode = strtolower(trim((string) ($emp['employee_type']['code'] ?? '')));
        if ($typeCode === 'tkg') {
            return false;
        }
        if (in_array($typeCode, ['management', 'pimpinan'], true)) {
            return true;
        }

        $userRole = strtolower(trim((string) ($emp['user_role'] ?? '')));
        if (in_array($userRole, ['pimpinan', 'kepala_sekolah', 'waka', 'manajemen'], true)) {
            return true;
        }

        $haystack = trim((string) ($emp['position'] ?? '') . ' ' . (string) ($emp['additional_position'] ?? ''));
        return preg_match('/\b(kepala\s*sekolah|kepsek|waka|wakil\s*kepala|direktur|manajemen|pimpinan)\b/i', $haystack) === 1;
    }

    /**
     * Tentukan apakah pegawai memiliki jabatan / kategori Tukang.
     */
    public static function isTukangEmployee(array $emp): bool
    {
        $typeCode = strtolower(trim((string) ($emp['employee_type']['code'] ?? '')));
        if ($typeCode === 'tkg') {
            return true;
        }

        $position = trim((string) ($emp['position'] ?? ($emp['subject_position'] ?? '')));
        $typeName = trim((string) ($emp['employee_type']['name'] ?? ($emp['employee_type_name'] ?? '')));

        return preg_match('/\btukang\b/i', $position) === 1
            || preg_match('/\btukang\b/i', $typeName) === 1;
    }

    /**
     * Get employees from all active school units (external APIs + internal units like PIMPINAN).
     *
     * @param bool|string $onlyActive If true/'current', excludes inactive; if 'active_only', strictly active.
     */
    public function getAllEmployees(bool|string $onlyActive = false): array
    {
        $allEmployees = \Illuminate\Support\Facades\Cache::remember('hrd_employees_all', 86400, function () {
            $activeUnits = SchoolUnit::where('is_active', true)->get();
            $externalUnits = $activeUnits->filter(fn ($u) => $u->isExternal());
            $internalUnits = $activeUnits->filter(fn ($u) => (bool) $u->is_internal);

            $result = [];
            $externalMap = [];

            if ($externalUnits->isNotEmpty()) {
                $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($externalUnits) {
                    return $externalUnits->map(function ($unit) use ($pool) {
                        return $pool->as($unit->id)
                            ->withHeaders([
                                'X-API-TOKEN' => $unit->api_token,
                                'Accept' => 'application/json',
                            ])->timeout(5)->get(rtrim($unit->api_url, '/') . '/employees');
                    });
                });

                foreach ($externalUnits as $unit) {
                    $response = $responses[$unit->id] ?? null;

                    if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                        $employees = $response->json('data') ?? [];

                        $parsedUrl = parse_url($unit->api_url);
                        $baseUrl = ($parsedUrl['scheme'] ?? 'http') . '://' . ($parsedUrl['host'] ?? 'localhost');
                        if (isset($parsedUrl['port'])) {
                            $baseUrl .= ':' . $parsedUrl['port'];
                        }

                        foreach ($employees as &$emp) {
                            $emp['unit_name'] = $unit->name;
                            $emp['unit_id'] = $unit->id;
                            $emp['unit_url'] = $baseUrl;
                            $emp['is_central'] = false;
                            $emp['is_linked_unit_employee'] = false;
                            $externalMap[$unit->id . '-' . ($emp['id'] ?? '')] = $emp;
                        }
                        unset($emp);

                        $result = array_merge($result, $employees);
                    } else {
                        $status = $response instanceof \Illuminate\Http\Client\Response ? $response->status() : 'Error/Timeout';
                        Log::error("Failed to fetch employees from unit {$unit->name}. Status: {$status}");
                    }
                }
            }

            if ($internalUnits->isNotEmpty()) {
                $internalMap = $internalUnits->keyBy('id');
                $pimpinanUnit = $internalUnits->first(fn ($u) => in_array(strtoupper((string) ($u->code ?: $u->name)), ['YAYASAN', 'PIMPINAN'], true)) ?? $internalUnits->first();

                // Otomatis tautkan Kepsek / Waka / Manajemen aktif dari setiap unit PAUD/SD/SMP ke unit internal YAYASAN (tanpa ganda)
                if ($pimpinanUnit && ! empty($externalMap)) {
                    $existingAll = CentralEmployee::withTrashed()
                        ->where('school_unit_id', $pimpinanUnit->id)
                        ->whereNotNull('linked_school_unit_id')
                        ->whereNotNull('linked_employee_id')
                        ->get()
                        ->keyBy(fn ($c) => $c->linked_school_unit_id . '-' . $c->linked_employee_id);

                    foreach ($externalMap as $extKey => $extEmp) {
                        $statusStr = strtolower(trim((string) ($extEmp['status'] ?? 'active')));
                        if (in_array($statusStr, ['inactive', 'nonaktif', '0', 'false'], true)) {
                            continue;
                        }
                        if (! self::isLeadershipEmployee($extEmp)) {
                            continue;
                        }
                        if ($existingAll->has($extKey)) {
                            continue;
                        }

                        CentralEmployee::create([
                            'school_unit_id' => $pimpinanUnit->id,
                            'linked_school_unit_id' => (int) $extEmp['unit_id'],
                            'linked_employee_id' => (int) $extEmp['id'],
                            'name' => $extEmp['raw_name'] ?? ($extEmp['name'] ?? 'Pimpinan Unit'),
                            'email' => $extEmp['email'] ?? null,
                            'employee_type_code' => $extEmp['employee_type']['code'] ?? 'management',
                            'gender' => $extEmp['gender'] ?? 'Male',
                            'position' => $extEmp['position'] ?? null,
                            'additional_position' => $extEmp['additional_position'] ?? null,
                            'zkteco_uid' => $extEmp['zkteco_uid'] ?? null,
                            'status' => $extEmp['status'] ?? 'Active',
                        ]);
                    }
                }

                $centralEmployees = CentralEmployee::with(['diplomas', 'linkedSchoolUnit'])
                    ->whereIn('school_unit_id', $internalUnits->pluck('id'))
                    ->orderBy('name')
                    ->get();

                foreach ($centralEmployees as $ce) {
                    $unitObj = $internalMap->get($ce->school_unit_id);
                    $linkedData = ($ce->linked_school_unit_id && $ce->linked_employee_id)
                        ? ($externalMap[$ce->linked_school_unit_id . '-' . $ce->linked_employee_id] ?? null)
                        : null;
                    $result[] = $ce->toHrdArray($unitObj, $linkedData);
                }
            }

            return $result;
        });

        $attSettings = EmployeeAttendanceSetting::resolveMap();
        $allEmployees = array_map(function (array $emp) use ($attSettings) {
            $key = (! empty($emp['is_linked_unit_employee']) && ! empty($emp['linked_school_unit_id']) && ! empty($emp['linked_employee_id']))
                ? ($emp['linked_school_unit_id'] . '-' . $emp['linked_employee_id'])
                : (($emp['unit_id'] ?? 0) . '-' . ($emp['id'] ?? 0));

            return array_merge($emp, EmployeeAttendanceSetting::extractFlags($attSettings[$key] ?? null));
        }, $allEmployees);

        // Strictly active only
        if ($onlyActive === 'active_only') {
            return array_values(array_filter($allEmployees, function ($emp) {
                if (!isset($emp['status']) || $emp['status'] === null || $emp['status'] === '') {
                    return true;
                }
                $status = strtolower(trim((string)$emp['status']));
                return in_array($status, ['active', 'aktif', '1', 'true']);
            }));
        }

        // When $onlyActive is true (or 'current'), include both Active and Leave (Cuti) employees,
        // and strictly exclude Inactive (Nonaktif) employees who have resigned/inactive.
        if ($onlyActive === true || $onlyActive === 'current') {
            return array_values(array_filter($allEmployees, function ($emp) {
                if (!isset($emp['status']) || $emp['status'] === null || $emp['status'] === '') {
                    return true;
                }
                $status = strtolower(trim((string)$emp['status']));
                return !in_array($status, ['inactive', 'nonaktif', '0', 'false']);
            }));
        }

        return $allEmployees;
    }

    /**
     * Get employees belonging to a single unit (supports both external & internal units).
     */
    public function getUnitEmployees(int|string $unitId, bool $onlyActive = false): array
    {
        return array_values(array_filter($this->getAllEmployees($onlyActive), function ($emp) use ($unitId) {
            return (string) ($emp['unit_id'] ?? '') === (string) $unitId;
        }));
    }

    /**
     * Deprecated: Use getAllEmployees() instead.
     */
    public function getSdEmployees(): array
    {
        return $this->getAllEmployees();
    }

    /**
     * Get attendances from all active school units for a specific date.
     */
    public function getAllAttendances(string $date): array
    {
        $cacheKey = 'sd_attendances_' . $date;
        $isToday = ($date === date('Y-m-d'));
        $cacheTime = $isToday ? 60 : 86400; // 1 minute for today, 24 hours for past dates

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, $cacheTime, function() use ($date) {
            $activeUnits = SchoolUnit::where('is_active', true)->external()->get();
            $allAttendances = [];

            if ($activeUnits->isEmpty()) {
                return [];
            }

            $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($activeUnits, $date) {
                return $activeUnits->map(function ($unit) use ($pool, $date) {
                    return $pool->as($unit->id)
                        ->withHeaders([
                            'X-API-TOKEN' => $unit->api_token,
                            'Accept' => 'application/json',
                        ])->timeout(5)->get(rtrim($unit->api_url, '/') . '/attendances', [
                            'date' => $date
                        ]);
                });
            });

            foreach ($activeUnits as $unit) {
                $response = $responses[$unit->id] ?? null;

                if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                    $attendances = $response->json('data') ?? [];
                    foreach ($attendances as &$att) {
                        $att['unit_name'] = $unit->name;
                        $att['unit_id'] = $unit->id;
                    }
                    $allAttendances = array_merge($allAttendances, $attendances);
                } else {
                    $status = $response instanceof \Illuminate\Http\Client\Response ? $response->status() : 'Error/Timeout';
                    Log::error("Failed to fetch attendances from unit {$unit->name}. Status: {$status}");
                }
            }

            return $allAttendances;
        });
    }

    /**
     * Deprecated: Use getAllAttendances() instead.
     */
    public function getSdAttendances(string $date): array
    {
        return $this->getAllAttendances($date);
    }

    /**
     * Flush all cached picket schedule & bonus picket data across HRD.
     */
    public function flushPicketCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('hrd_picket_assignments_all_all');
        $ver = (int) \Illuminate\Support\Facades\Cache::get('hrd_picket_cache_ver', 1);
        \Illuminate\Support\Facades\Cache::put('hrd_picket_cache_ver', $ver + 1, 86400 * 30);
    }

    /**
     * Fetch picket board & management data for a specific unit & optional academic year.
     */
    public function getUnitPicketManagementData(SchoolUnit $unit, ?int $academicYearId = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $empty = [
            'schedules' => [],
            'swaps' => [],
            'all_swaps' => [],
            'areas' => [],
            'academic_years' => [],
            'active_academic_year_id' => null,
        ];

        if ($unit->is_internal) {
            return $this->getInternalUnitPicketData($unit, $startDate, $endDate);
        }

        if (! $unit->isExternal() || empty($unit->api_url)) {
            return $empty;
        }

        try {
            $params = [];
            if ($academicYearId) {
                $params['academic_year_id'] = $academicYearId;
            }

            $response = Http::withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->timeout(8)->get(rtrim($unit->api_url, '/') . '/picket-assignments', $params);

            if (! $response->successful()) {
                Log::warning("Failed to fetch picket management data from unit {$unit->name}. Status: {$response->status()}");
                return $empty;
            }

            $unitData = $response->json('data') ?? [];
            foreach (['schedules', 'swaps', 'all_swaps', 'areas'] as $key) {
                if (! empty($unitData[$key]) && is_array($unitData[$key])) {
                    foreach ($unitData[$key] as &$item) {
                        $item['school_unit_id'] = $unit->id;
                        $item['unit_name'] = $unit->name;
                    }
                    unset($item);
                } else {
                    $unitData[$key] = [];
                }
            }

            return array_merge($empty, $unitData);
        } catch (\Throwable $e) {
            Log::warning("Exception fetching picket management data from unit {$unit->name}: " . $e->getMessage());
            return $empty;
        }
    }

    /**
     * Forward picket create/update/delete/decision actions to the target school unit API.
     *
     * @return array{success: bool, message: string, data?: mixed}
     */
    public function forwardPicketRequest(SchoolUnit $unit, string $method, string $endpoint, array $payload = []): array
    {
        if (! $unit->isExternal() || empty($unit->api_url)) {
            return [
                'success' => false,
                'message' => 'Unit sekolah tidak mendukung sinkronisasi API eksternal.',
            ];
        }

        try {
            $url = rtrim($unit->api_url, '/') . '/' . ltrim($endpoint, '/');
            $http = Http::withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->timeout(10);

            $methodLower = strtolower($method);
            $response = match ($methodLower) {
                'post' => $http->post($url, $payload),
                'put' => $http->put($url, $payload),
                'delete' => $http->delete($url, $payload),
                default => $http->get($url, $payload),
            };

            if ($response->successful()) {
                $this->flushPicketCache();
                return [
                    'success' => true,
                    'message' => (string) ($response->json('message') ?? 'Perubahan berhasil disimpan ke unit.'),
                    'data' => $response->json('data'),
                ];
            }

            $errMsg = (string) ($response->json('message') ?? '');
            if ($errMsg === '' && $response->json('errors')) {
                $errors = collect($response->json('errors'))->flatten()->implode(' ');
                $errMsg = $errors;
            }

            return [
                'success' => false,
                'message' => $errMsg !== '' ? $errMsg : "Gagal menghubungi API unit {$unit->name} (HTTP {$response->status()}).",
            ];
        } catch (\Throwable $e) {
            Log::warning("Picket API request failed [{$method} {$endpoint}] on unit {$unit->name}: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan koneksi ke unit: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Build picket data for an internal unit (e.g. YAYASAN) stored locally in HRD.
     */
    public function getInternalUnitPicketData(SchoolUnit $unit, ?string $startDate = null, ?string $endDate = null): array
    {
        $schedulesQuery = CentralPicketSchedule::with(['picketArea', 'employee'])
            ->where('school_unit_id', $unit->id)
            ->whereHas('picketArea', fn ($q) => $q->where('is_active', true));

        if ($startDate && $endDate) {
            $schedulesQuery->where(function ($q) use ($startDate, $endDate) {
                $q->where(fn ($sq) => $sq->whereNull('start_date')->orWhere('start_date', '<=', $endDate))
                    ->where(fn ($sq) => $sq->whereNull('end_date')->orWhere('end_date', '>=', $startDate));
            });
        }

        $schedules = $schedulesQuery->get()->map(function (CentralPicketSchedule $s) use ($unit) {
            $startTime = $s->picketArea?->start_time ? substr($s->picketArea->start_time, 0, 5) : '06:30';
            $endTime = $s->picketArea?->end_time ? substr($s->picketArea->end_time, 0, 5) : '07:00';

            return [
                'id' => $s->id,
                'school_unit_id' => $unit->id,
                'unit_name' => $unit->name,
                'employee_id' => $s->central_employee_id,
                'employee_name' => $s->employee?->full_name ?? '-',
                'employee_position' => $s->employee?->position ?: 'Pegawai ' . $unit->name,
                'employee_photo' => $s->employee?->photo,
                'day_of_week' => (int) $s->day_of_week,
                'start_date' => $s->start_date?->format('Y-m-d'),
                'end_date' => $s->end_date?->format('Y-m-d'),
                'picket_area_id' => $s->central_picket_area_id,
                'picket_area_name' => $s->picketArea?->name ?? 'Area Piket',
                'picket_area_jobs' => $s->picketArea?->jobs,
                'start_time' => $startTime . ':00',
                'end_time' => $endTime . ':00',
                'duty_hours' => $s->picketArea?->duty_hours ?? "{$startTime} - {$endTime}",
            ];
        })->values()->all();

        $mapSwap = function (CentralPicketSwap $sw) use ($unit) {
            return [
                'id' => $sw->id,
                'school_unit_id' => $unit->id,
                'unit_name' => $unit->name,
                'requester_id' => $sw->requester_id,
                'requester_name' => $sw->requester?->full_name ?? '-',
                'requested_date' => $sw->requested_date?->format('Y-m-d'),
                'target_employee_id' => $sw->target_employee_id,
                'target_employee_name' => $sw->targetEmployee?->full_name ?? '-',
                'target_date' => $sw->target_date?->format('Y-m-d'),
                'status' => $sw->status,
                'notes' => $sw->notes,
                'created_at' => $sw->created_at?->toIso8601String(),
            ];
        };

        $swapsQuery = CentralPicketSwap::with(['requester', 'targetEmployee'])
            ->where('school_unit_id', $unit->id)
            ->where('status', 'approved');
        if ($startDate && $endDate) {
            $swapsQuery->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('requested_date', [$startDate, $endDate])
                    ->orWhereBetween('target_date', [$startDate, $endDate]);
            });
        }
        $swaps = $swapsQuery->get()->map($mapSwap)->values()->all();

        $allSwaps = CentralPicketSwap::with(['requester', 'targetEmployee'])
            ->where('school_unit_id', $unit->id)
            ->orderByDesc('created_at')
            ->get()
            ->map($mapSwap)
            ->values()
            ->all();

        $areas = CentralPicketArea::withCount('schedules')
            ->where('school_unit_id', $unit->id)
            ->orderBy('id')
            ->get()
            ->map(function (CentralPicketArea $area) use ($unit) {
                $startTime = $area->start_time ? substr($area->start_time, 0, 5) : '06:30';
                $endTime = $area->end_time ? substr($area->end_time, 0, 5) : '07:00';

                return [
                    'id' => $area->id,
                    'school_unit_id' => $unit->id,
                    'unit_name' => $unit->name,
                    'name' => $area->name,
                    'jobs' => $area->jobs,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'duty_hours' => $area->duty_hours ?: "{$startTime} - {$endTime}",
                    'is_active' => (bool) $area->is_active,
                    'schedules_count' => (int) ($area->schedules_count ?? 0),
                ];
            })
            ->values()
            ->all();

        return [
            'schedules' => $schedules,
            'swaps' => $swaps,
            'all_swaps' => $allSwaps,
            'areas' => $areas,
            'academic_years' => [],
            'active_academic_year_id' => null,
        ];
    }

    /**
     * Execute picket CRUD & swap decision directly for internal units (e.g. YAYASAN).
     *
     * @return array{success: bool, message: string, data?: mixed}
     */
    public function handleInternalPicketAction(SchoolUnit $unit, string $action, array $payload = [], ?int $id = null): array
    {
        if (! $unit->is_internal) {
            return ['success' => false, 'message' => 'Unit ini dikelola melalui API unit eksternal.'];
        }

        try {
            if ($action === 'assign_store') {
                $area = CentralPicketArea::where('school_unit_id', $unit->id)->findOrFail((int) $payload['picket_area_id']);
                $emp = CentralEmployee::where('school_unit_id', $unit->id)->findOrFail((int) $payload['employee_id']);

                $existing = CentralPicketSchedule::where('school_unit_id', $unit->id)
                    ->where('central_picket_area_id', $area->id)
                    ->where('day_of_week', (int) $payload['day_of_week'])
                    ->where('central_employee_id', $emp->id)
                    ->first();

                if ($existing) {
                    return ['success' => false, 'message' => 'Pegawai tersebut sudah terjadwal pada area dan hari yang sama.'];
                }

                CentralPicketSchedule::create([
                    'school_unit_id' => $unit->id,
                    'central_picket_area_id' => $area->id,
                    'day_of_week' => (int) $payload['day_of_week'],
                    'central_employee_id' => $emp->id,
                ]);
                $this->flushPicketCache();

                return ['success' => true, 'message' => "Penugasan piket {$emp->full_name} di {$area->name} berhasil ditambahkan."];
            }

            if ($action === 'assign_destroy') {
                CentralPicketSchedule::where('school_unit_id', $unit->id)->findOrFail((int) $id)->delete();
                $this->flushPicketCache();

                return ['success' => true, 'message' => 'Penugasan piket berhasil dihapus.'];
            }

            if ($action === 'area_store' || $action === 'area_update') {
                $startShort = ! empty($payload['start_time']) ? substr(trim((string) $payload['start_time']), 0, 5) : '06:30';
                $endShort = ! empty($payload['end_time']) ? substr(trim((string) $payload['end_time']), 0, 5) : '07:00';
                $attrs = [
                    'school_unit_id' => $unit->id,
                    'name' => trim((string) $payload['name']),
                    'jobs' => $payload['jobs'] ?? null,
                    'start_time' => $startShort . ':00',
                    'end_time' => $endShort . ':00',
                    'duty_hours' => ! empty($payload['duty_hours']) ? $payload['duty_hours'] : "{$startShort} - {$endShort}",
                    'is_active' => (bool) ($payload['is_active'] ?? true),
                ];

                if ($action === 'area_store') {
                    CentralPicketArea::create($attrs);
                    $this->flushPicketCache();

                    return ['success' => true, 'message' => "Area piket {$attrs['name']} berhasil dibuat."];
                }

                $area = CentralPicketArea::where('school_unit_id', $unit->id)->findOrFail((int) $id);
                $area->update($attrs);
                $this->flushPicketCache();

                return ['success' => true, 'message' => "Area piket {$area->name} berhasil diperbarui."];
            }

            if ($action === 'area_destroy') {
                CentralPicketArea::where('school_unit_id', $unit->id)->findOrFail((int) $id)->delete();
                $this->flushPicketCache();

                return ['success' => true, 'message' => 'Area piket dan penugasannya berhasil dihapus.'];
            }

            if ($action === 'swap_decision') {
                $swap = CentralPicketSwap::where('school_unit_id', $unit->id)->findOrFail((int) $id);
                $decision = $payload['decision'] ?? '';
                if ($decision === 'approve') {
                    if ($swap->status !== 'approved_by_target') {
                        return ['success' => false, 'message' => 'Permohonan hanya dapat disetujui setelah disetujui oleh petugas pengganti.'];
                    }
                    $swap->update(['status' => 'approved', 'approved_by_id' => auth()->id()]);
                    $this->flushPicketCache();

                    return ['success' => true, 'message' => 'Permohonan tukar piket resmi disetujui.'];
                }

                if ($decision === 'reject') {
                    if (! in_array($swap->status, ['pending', 'approved_by_target'], true)) {
                        return ['success' => false, 'message' => 'Status permohonan tidak dapat ditolak lagi.'];
                    }
                    $swap->update(['status' => 'rejected', 'approved_by_id' => auth()->id()]);
                    $this->flushPicketCache();

                    return ['success' => true, 'message' => 'Permohonan tukar piket telah ditolak.'];
                }
            }

            return ['success' => false, 'message' => 'Aksi piket internal tidak dikenali.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get picket assignments (schedules & approved swaps) from all active school units (external + internal).
     */
    public function getAllPicketAssignments(?string $startDate = null, ?string $endDate = null): array
    {
        $ver = (int) \Illuminate\Support\Facades\Cache::get('hrd_picket_cache_ver', 1);
        $cacheKey = 'hrd_picket_assignments_v' . $ver . '_' . ($startDate ?: 'all') . '_' . ($endDate ?: 'all');

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function () use ($startDate, $endDate) {
            $activeUnits = SchoolUnit::where('is_active', true)->external()->get();
            $internalUnits = SchoolUnit::where('is_active', true)->internal()->get();
            $picketData = [
                'schedules' => [],
                'swaps' => [],
            ];

            foreach ($internalUnits as $internalUnit) {
                $internalData = $this->getInternalUnitPicketData($internalUnit, $startDate, $endDate);
                $picketData['schedules'] = array_merge($picketData['schedules'], $internalData['schedules']);
                $picketData['swaps'] = array_merge($picketData['swaps'], $internalData['swaps']);
            }

            if ($activeUnits->isEmpty()) {
                return $picketData;
            }

            $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($activeUnits, $startDate, $endDate) {
                return $activeUnits->map(function ($unit) use ($pool, $startDate, $endDate) {
                    $params = [];
                    if ($startDate && $endDate) {
                        $params['start_date'] = $startDate;
                        $params['end_date'] = $endDate;
                    }
                    return $pool->as($unit->id)
                        ->withHeaders([
                            'X-API-TOKEN' => $unit->api_token,
                            'Accept' => 'application/json',
                        ])->timeout(5)->get(rtrim($unit->api_url, '/') . '/picket-assignments', $params);
                });
            });

            foreach ($activeUnits as $unit) {
                $response = $responses[$unit->id] ?? null;

                if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                    $unitData = $response->json('data') ?? [];

                    $unitSchedules = $unitData['schedules'] ?? [];
                    foreach ($unitSchedules as &$sched) {
                        $sched['school_unit_id'] = $unit->id;
                        $sched['unit_name'] = $unit->name;
                    }
                    unset($sched);
                    $picketData['schedules'] = array_merge($picketData['schedules'], $unitSchedules);

                    $unitSwaps = $unitData['swaps'] ?? [];
                    foreach ($unitSwaps as &$sw) {
                        $sw['school_unit_id'] = $unit->id;
                        $sw['unit_name'] = $unit->name;
                    }
                    unset($sw);
                    $picketData['swaps'] = array_merge($picketData['swaps'], $unitSwaps);
                } else {
                    $status = $response instanceof \Illuminate\Http\Client\Response ? $response->status() : 'Error/Timeout';
                    Log::warning("Failed to fetch picket assignments from unit {$unit->name}. Status: {$status}");
                }
            }

            return $picketData;
        });
    }
}
