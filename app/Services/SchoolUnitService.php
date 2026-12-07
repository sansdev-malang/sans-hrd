<?php

namespace App\Services;

use App\Models\CentralEmployee;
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
     * Get picket assignments (schedules & approved swaps) from all active school units.
     */
    public function getAllPicketAssignments(?string $startDate = null, ?string $endDate = null): array
    {
        $cacheKey = 'hrd_picket_assignments_' . ($startDate ?: 'all') . '_' . ($endDate ?: 'all');
        
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 300, function() use ($startDate, $endDate) {
            $activeUnits = SchoolUnit::where('is_active', true)->external()->get();
            $picketData = [
                'schedules' => [],
                'swaps' => [],
            ];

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
                    $picketData['schedules'] = array_merge($picketData['schedules'], $unitSchedules);

                    $unitSwaps = $unitData['swaps'] ?? [];
                    foreach ($unitSwaps as &$sw) {
                        $sw['school_unit_id'] = $unit->id;
                        $sw['unit_name'] = $unit->name;
                    }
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
