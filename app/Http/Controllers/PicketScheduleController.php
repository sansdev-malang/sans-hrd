<?php

namespace App\Http\Controllers;

use App\Models\SchoolUnit;
use App\Services\SchoolUnitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PicketScheduleController extends Controller
{
    protected SchoolUnitService $service;

    public function __construct(SchoolUnitService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of picket schedules, areas, and swaps from school units with full HRD management.
     */
    public function index(Request $request)
    {
        $unitId = $request->query('unit_id');
        $search = $request->query('search');
        $activeTab = $request->query('tab', 'schedules');
        $academicYearId = $request->query('academic_year_id');

        $activeUnits = SchoolUnit::where('is_active', true)
            ->orderByRaw('CASE WHEN is_internal = 1 THEN 1 ELSE 0 END, id ASC')
            ->get();

        // Default to first active school unit (PAUD / SD / SMP / YAYASAN)
        $selectedUnit = $unitId
            ? ($activeUnits->firstWhere('id', (int) $unitId) ?? $activeUnits->first())
            : $activeUnits->first();
        $unitId = $selectedUnit ? (string) $selectedUnit->id : null;

        $picketData = $selectedUnit
            ? $this->service->getUnitPicketManagementData($selectedUnit, $academicYearId ? (int) $academicYearId : null)
            : ['schedules' => [], 'swaps' => [], 'all_swaps' => [], 'areas' => [], 'academic_years' => [], 'active_academic_year_id' => null];

        $rawSchedules = collect($picketData['schedules'] ?? []);
        $rawAreas = collect($picketData['areas'] ?? []);
        $rawSwaps = collect(! empty($picketData['all_swaps']) ? $picketData['all_swaps'] : ($picketData['swaps'] ?? []));
        $academicYears = collect($picketData['academic_years'] ?? []);
        $selectedYearId = $academicYearId
            ? (int) $academicYearId
            : ($picketData['active_academic_year_id'] ?? ($academicYears->first()['id'] ?? null));

        // Filter Swaps by search keyword
        $filteredSwaps = $rawSwaps;
        if (! empty($search)) {
            $keyword = strtolower(trim($search));
            $filteredSwaps = $filteredSwaps->filter(function ($item) use ($keyword) {
                $reqName = strtolower($item['requester_name'] ?? '');
                $targetName = strtolower($item['target_employee_name'] ?? '');
                $unit = strtolower($item['unit_name'] ?? '');
                return str_contains($reqName, $keyword) || str_contains($targetName, $keyword) || str_contains($unit, $keyword);
            });
        }

        // Prioritize swaps awaiting Admin/HRD approval at the top, then sort by newest date
        $swaps = $filteredSwaps->sortByDesc(function ($item) {
            $priority = match ($item['status'] ?? 'pending') {
                'approved_by_target' => '3',
                'pending' => '2',
                'approved' => '1',
                default => '0',
            };
            return $priority . '|' . ($item['target_date'] ?? $item['requested_date'] ?? '');
        })->values();

        // Build Matrix Boards for selected unit including empty active areas
        $unitBoards = [];
        if ($selectedUnit) {
            $areasMap = [];
            foreach ($rawAreas as $area) {
                if (! ($area['is_active'] ?? true)) {
                    continue;
                }
                $areaKey = (string) $area['id'];
                $areasMap[$areaKey] = [
                    'id' => $area['id'],
                    'name' => $area['name'] ?? 'Area Piket',
                    'duty_hours' => $area['duty_hours'] ?? '06:30 - 07:00',
                    'start_time' => $area['start_time'] ?? '06:30',
                    'end_time' => $area['end_time'] ?? '07:00',
                    'jobs' => $area['jobs'] ?? null,
                    'is_active' => (bool) ($area['is_active'] ?? true),
                    'days' => [1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => []],
                ];
            }

            foreach ($rawSchedules as $sched) {
                $areaKey = (string) ($sched['picket_area_id'] ?? $sched['picket_area_name']);
                if (! isset($areasMap[$areaKey])) {
                    $areasMap[$areaKey] = [
                        'id' => $sched['picket_area_id'] ?? null,
                        'name' => $sched['picket_area_name'] ?? 'Area Piket',
                        'duty_hours' => $sched['duty_hours'] ?? ($sched['start_time'] ? substr($sched['start_time'], 0, 5) . ' - ' . substr($sched['end_time'] ?? '07:00:00', 0, 5) : '06:30 - 07:00'),
                        'start_time' => ! empty($sched['start_time']) ? substr($sched['start_time'], 0, 5) : '06:30',
                        'end_time' => ! empty($sched['end_time']) ? substr($sched['end_time'], 0, 5) : '07:00',
                        'jobs' => $sched['picket_area_jobs'] ?? null,
                        'is_active' => true,
                        'days' => [1 => [], 2 => [], 3 => [], 4 => [], 5 => [], 6 => []],
                    ];
                }
                $dayNum = (int) ($sched['day_of_week'] ?? 1);
                if (isset($areasMap[$areaKey]['days'][$dayNum])) {
                    $areasMap[$areaKey]['days'][$dayNum][] = $sched;
                }
            }

            $unitBoards[$selectedUnit->id] = [
                'unit' => $selectedUnit,
                'areas' => array_values($areasMap),
                'total_schedules' => $rawSchedules->count(),
            ];
        }

        // Active employees in selected unit for assignment picker
        $unitEmployees = collect();
        if ($selectedUnit) {
            if ($selectedUnit->is_internal) {
                $unitEmployees = collect($this->service->getAllEmployees('active_only'))
                    ->filter(fn ($emp) => (string) ($emp['unit_id'] ?? '') === (string) $selectedUnit->id && empty($emp['is_linked_unit_employee']))
                    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values();
            } else {
                $unitEmployees = collect($this->service->getAllEmployees('active_only'))
                    ->filter(fn ($emp) => (string) ($emp['unit_id'] ?? '') === (string) $selectedUnit->id && empty($emp['is_central']))
                    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values();
            }
        }

        // Summary statistics for currently selected unit
        $stats = [
            'total_assignments' => $rawSchedules->count(),
            'total_teachers' => $rawSchedules->pluck('employee_id')->unique()->count(),
            'total_areas' => $rawAreas->where('is_active', true)->count() ?: $rawSchedules->pluck('picket_area_name')->unique()->count(),
            'total_swaps' => $filteredSwaps->count(),
            'pending_admin_swaps' => $rawSwaps->where('status', 'approved_by_target')->count(),
        ];

        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $allAreas = $rawAreas->values();

        return mobile_view('picket-schedules.index', compact(
            'activeUnits',
            'selectedUnit',
            'unitBoards',
            'allAreas',
            'unitEmployees',
            'academicYears',
            'selectedYearId',
            'swaps',
            'stats',
            'unitId',
            'search',
            'activeTab',
            'days'
        ));
    }

    /**
     * Force sync / refresh picket assignments cache from all units.
     */
    public function sync(Request $request)
    {
        $this->service->flushPicketCache();
        $this->service->getAllPicketAssignments();

        return redirect()->route('picket-schedules.index', array_filter([
            'unit_id' => $request->input('unit_id'),
            'tab' => $request->input('tab'),
            'academic_year_id' => $request->input('academic_year_id'),
        ]))->with('success', 'Data jadwal piket dan tukar piket berhasil disinkronkan dari seluruh unit sekolah!');
    }

    /**
     * Create or update a teacher picket assignment in the target unit.
     */
    public function storeAssignment(Request $request)
    {
        $validated = $request->validate([
            'school_unit_id' => 'required|exists:school_units,id',
            'picket_area_id' => 'required|integer',
            'day_of_week' => 'required|integer|between:1,6',
            'employee_id' => 'required|integer',
            'academic_year_id' => 'nullable|integer',
            'tab' => 'nullable|string',
        ]);

        $unit = SchoolUnit::where('is_active', true)->findOrFail($validated['school_unit_id']);
        $payload = [
            'picket_area_id' => (int) $validated['picket_area_id'],
            'day_of_week' => (int) $validated['day_of_week'],
            'employee_id' => (int) $validated['employee_id'],
            'academic_year_id' => ! empty($validated['academic_year_id']) ? (int) $validated['academic_year_id'] : null,
        ];
        $result = $unit->is_internal
            ? $this->service->handleInternalPicketAction($unit, 'assign_store', $payload)
            : $this->service->forwardPicketRequest($unit, 'post', 'picket-schedules/assignments', $payload);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        return redirect()->route('picket-schedules.index', array_filter([
            'unit_id' => $unit->id,
            'tab' => $validated['tab'] ?? 'schedules',
            'academic_year_id' => $validated['academic_year_id'] ?? null,
        ]))->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Delete a teacher picket assignment in the target unit.
     */
    public function destroyAssignment(Request $request, $unitId, $id)
    {
        $unit = SchoolUnit::where('is_active', true)->findOrFail($unitId);
        $result = $unit->is_internal
            ? $this->service->handleInternalPicketAction($unit, 'assign_destroy', [], (int) $id)
            : $this->service->forwardPicketRequest($unit, 'delete', "picket-schedules/assignments/{$id}");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        return redirect()->route('picket-schedules.index', array_filter([
            'unit_id' => $unit->id,
            'tab' => $request->input('tab', 'schedules'),
            'academic_year_id' => $request->input('academic_year_id'),
        ]))->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Create a new picket area in the target unit.
     */
    public function storeArea(Request $request)
    {
        $validated = $request->validate([
            'school_unit_id' => 'required|exists:school_units,id',
            'name' => 'required|string|max:255',
            'jobs' => 'nullable|string',
            'start_time' => 'nullable|string|max:10',
            'end_time' => 'nullable|string|max:10',
            'duty_hours' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
            'academic_year_id' => 'nullable|integer',
            'tab' => 'nullable|string',
        ]);

        $unit = SchoolUnit::where('is_active', true)->findOrFail($validated['school_unit_id']);
        $payload = [
            'name' => $validated['name'],
            'jobs' => $validated['jobs'] ?? null,
            'start_time' => $validated['start_time'] ?? '06:30',
            'end_time' => $validated['end_time'] ?? '07:00',
            'duty_hours' => $validated['duty_hours'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];
        $result = $unit->is_internal
            ? $this->service->handleInternalPicketAction($unit, 'area_store', $payload)
            : $this->service->forwardPicketRequest($unit, 'post', 'picket-schedules/areas', $payload);

        return redirect()->route('picket-schedules.index', array_filter([
            'unit_id' => $unit->id,
            'tab' => $validated['tab'] ?? 'areas',
            'academic_year_id' => $validated['academic_year_id'] ?? null,
        ]))->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Update a picket area in the target unit.
     */
    public function updateArea(Request $request, $unitId, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'jobs' => 'nullable|string',
            'start_time' => 'nullable|string|max:10',
            'end_time' => 'nullable|string|max:10',
            'duty_hours' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
            'academic_year_id' => 'nullable|integer',
            'tab' => 'nullable|string',
        ]);

        $unit = SchoolUnit::where('is_active', true)->findOrFail($unitId);
        $payload = [
            'name' => $validated['name'],
            'jobs' => $validated['jobs'] ?? null,
            'start_time' => $validated['start_time'] ?? '06:30',
            'end_time' => $validated['end_time'] ?? '07:00',
            'duty_hours' => $validated['duty_hours'] ?? null,
            'is_active' => $request->boolean('is_active', false),
        ];
        $result = $unit->is_internal
            ? $this->service->handleInternalPicketAction($unit, 'area_update', $payload, (int) $id)
            : $this->service->forwardPicketRequest($unit, 'put', "picket-schedules/areas/{$id}", $payload);

        return redirect()->route('picket-schedules.index', array_filter([
            'unit_id' => $unit->id,
            'tab' => $validated['tab'] ?? 'areas',
            'academic_year_id' => $validated['academic_year_id'] ?? null,
        ]))->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Delete a picket area in the target unit.
     */
    public function destroyArea(Request $request, $unitId, $id)
    {
        $unit = SchoolUnit::where('is_active', true)->findOrFail($unitId);
        $result = $unit->is_internal
            ? $this->service->handleInternalPicketAction($unit, 'area_destroy', [], (int) $id)
            : $this->service->forwardPicketRequest($unit, 'delete', "picket-schedules/areas/{$id}");

        return redirect()->route('picket-schedules.index', array_filter([
            'unit_id' => $unit->id,
            'tab' => $request->input('tab', 'areas'),
            'academic_year_id' => $request->input('academic_year_id'),
        ]))->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Approve or reject a picket swap request in the target unit.
     */
    public function swapDecision(Request $request, $unitId, $id)
    {
        $validated = $request->validate([
            'decision' => 'required|in:approve,reject',
            'academic_year_id' => 'nullable|integer',
        ]);

        $unit = SchoolUnit::where('is_active', true)->findOrFail($unitId);
        $payload = ['decision' => $validated['decision']];
        $result = $unit->is_internal
            ? $this->service->handleInternalPicketAction($unit, 'swap_decision', $payload, (int) $id)
            : $this->service->forwardPicketRequest($unit, 'post', "picket-schedules/swaps/{$id}/decision", $payload);

        return redirect()->route('picket-schedules.index', array_filter([
            'unit_id' => $unit->id,
            'tab' => 'swaps',
            'academic_year_id' => $validated['academic_year_id'] ?? null,
        ]))->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
