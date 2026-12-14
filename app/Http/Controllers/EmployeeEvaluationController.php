<?php

namespace App\Http\Controllers;

use App\Models\CentralEmployee;
use App\Models\EmployeeEvaluation;
use App\Models\EmployeeMutation;
use App\Models\SchoolUnit;
use App\Services\SchoolUnitService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EmployeeEvaluationController extends Controller
{
    public function __construct(
        protected SchoolUnitService $unitService
    ) {}

    public function index(Request $request)
    {
        $schoolUnits = SchoolUnit::where('is_active', true)->orderBy('name')->get();
        $rawEmployees = $this->excludeMutatedOut($this->unitService->getAllEmployees());
        $collection = collect($rawEmployees)
            ->reject(fn ($emp) => SchoolUnitService::isTukangEmployee((array) $emp));

        // Hide strictly inactive employees so HRD sees active workforce by default
        $collection = $collection->filter(function ($emp) {
            $rawStatus = strtolower(trim((string) ($emp['status'] ?? 'active')));
            return ! in_array($rawStatus, ['inactive', 'nonaktif', '0', 'false'], true);
        });

        // Filter unit (avoid duplicate linked rows in Yayasan when viewing all units)
        $unitFilter = $request->query('unit');

        // Extract unique positions (jabatan) filtered by unit if specified (aligned with Data Pegawai)
        $filteredForPos = $collection;
        if (! empty($unitFilter)) {
            $filteredForPos = $filteredForPos->filter(fn ($emp) => (string) ($emp['unit_id'] ?? '') === (string) $unitFilter);
        }
        $positions = $filteredForPos
            ->map(fn ($emp) => $emp['position'] ?? ($emp['subject_position'] ?? null))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        if (! empty($unitFilter)) {
            $collection = $collection->filter(fn ($emp) => (string) ($emp['unit_id'] ?? '') === (string) $unitFilter);
        } else {
            $collection = $collection->filter(fn ($emp) => empty($emp['is_linked_unit_employee']));
        }

        // Position filter
        $position = $request->query('position');
        if (! empty($position)) {
            if (! $positions->contains($position)) {
                $position = null;
            } else {
                $collection = $collection->filter(function ($emp) use ($position) {
                    $empPos = $emp['position'] ?? ($emp['subject_position'] ?? '');
                    return (string) $empPos === (string) $position;
                });
            }
        }

        // Load all evaluations ordered newest first
        $allEvaluations = EmployeeEvaluation::with(['creator', 'updater', 'schoolUnit'])
            ->orderByDesc('evaluation_date')
            ->orderByDesc('id')
            ->get();

        // Map evaluations onto each employee
        $mapped = $collection->map(function ($emp) use ($allEvaluations) {
            $isLinkedCentral = ! empty($emp['is_linked_unit_employee']) && ! empty($emp['linked_school_unit_id']);
            $effUnitId = (int) ($isLinkedCentral ? $emp['linked_school_unit_id'] : ($emp['unit_id'] ?? 0));
            $effEmpId = (int) ($isLinkedCentral ? $emp['linked_employee_id'] : ($emp['id'] ?? 0));
            $emailKey = ! empty($emp['email']) ? strtolower(trim((string) $emp['email'])) : null;

            $empEvals = $allEvaluations->filter(function (EmployeeEvaluation $ev) use ($effUnitId, $effEmpId, $emp, $isLinkedCentral, $emailKey) {
                if ((int) $ev->school_unit_id === $effUnitId && (int) $ev->employee_id === $effEmpId) {
                    return true;
                }
                if (! empty($emp['is_central']) && ! $isLinkedCentral && (int) $ev->central_employee_id === $effEmpId) {
                    return true;
                }
                if ($emailKey && $ev->employee_email && strtolower(trim((string) $ev->employee_email)) === $emailKey) {
                    return true;
                }
                return false;
            })->values();

            $latestEval = $empEvals->first();
            $monitoringCount = $empEvals->where('status', EmployeeEvaluation::STATUS_MONITORING)->count();
            $unacknowledgedCount = $empEvals->filter(fn (EmployeeEvaluation $ev) => (bool) ($ev->requires_acknowledgement ?? true) && is_null($ev->acknowledged_at))->count();
            $acknowledgedCount = $empEvals->whereNotNull('acknowledged_at')->count();

            $resolvedPhoto = '';
            if (! empty($emp['photo'])) {
                if (! empty($emp['photo_url'])) {
                    $resolvedPhoto = (string) $emp['photo_url'];
                } else {
                    $baseUrl = rtrim((string) ($emp['unit_url'] ?? ''), '/');
                    if ($baseUrl !== '') {
                        $resolvedPhoto = str_contains((string) $emp['photo'], 'photos/')
                            ? $baseUrl . '/storage/' . ltrim((string) $emp['photo'], '/')
                            : $baseUrl . '/storage/photos/' . ltrim((string) $emp['photo'], '/');
                    }
                }
            }

            $emp['effective_unit_id'] = $effUnitId;
            $emp['effective_employee_id'] = $effEmpId;
            $emp['is_central_canonical'] = ! empty($emp['is_central']) && ! $isLinkedCentral;
            $emp['photo_url_resolved'] = $resolvedPhoto;
            $emp['evaluations'] = $empEvals;
            $emp['latest_evaluation'] = $latestEval;
            $emp['evaluation_count'] = $empEvals->count();
            $emp['monitoring_count'] = $monitoringCount;
            $emp['unacknowledged_count'] = $unacknowledgedCount;
            $emp['acknowledged_count'] = $acknowledgedCount;

            return $emp;
        });

        // Summary counters (across selected unit/active employees before search/status filter)
        $stats = [
            'total_employees' => $mapped->count(),
            'evaluated_employees' => $mapped->filter(fn ($e) => $e['evaluation_count'] > 0)->count(),
            'monitoring_employees' => $mapped->filter(fn ($e) => $e['monitoring_count'] > 0)->count(),
            'unacknowledged_employees' => $mapped->filter(fn ($e) => $e['unacknowledged_count'] > 0)->count(),
            'unacknowledged_notes' => $mapped->sum('unacknowledged_count'),
            'total_notes' => $mapped->sum('evaluation_count'),
        ];

        // Search filter (name, NIY, position, email, or evaluation content)
        if ($request->filled('search')) {
            $search = strtolower(trim((string) $request->query('search')));
            $mapped = $mapped->filter(function ($emp) use ($search) {
                if (str_contains(strtolower((string) ($emp['name'] ?? '')), $search)
                    || str_contains(strtolower((string) ($emp['niy'] ?? '')), $search)
                    || str_contains(strtolower((string) ($emp['email'] ?? '')), $search)
                    || str_contains(strtolower((string) ($emp['position'] ?? ($emp['subject_position'] ?? ''))), $search)) {
                    return true;
                }

                return $emp['evaluations']->contains(function (EmployeeEvaluation $ev) use ($search) {
                    return str_contains(strtolower((string) $ev->case_title), $search)
                        || str_contains(strtolower((string) $ev->evaluation_result), $search)
                        || str_contains(strtolower((string) $ev->follow_up), $search);
                });
            });
        }

        // Evaluation status filter + smart display_evaluation resolution per active filter
        $evalStatus = (string) $request->query('eval_status', '');
        if ($evalStatus === 'has_notes') {
            $mapped = $mapped->filter(fn ($e) => $e['evaluation_count'] > 0);
        } elseif ($evalStatus === 'unacknowledged') {
            $mapped = $mapped->filter(fn ($e) => $e['unacknowledged_count'] > 0);
        } elseif ($evalStatus === 'acknowledged') {
            $mapped = $mapped->filter(fn ($e) => $e['acknowledged_count'] > 0 && $e['unacknowledged_count'] === 0);
        } elseif ($evalStatus === 'monitoring') {
            $mapped = $mapped->filter(fn ($e) => $e['monitoring_count'] > 0);
        } elseif ($evalStatus === 'resolved') {
            $mapped = $mapped->filter(fn ($e) => $e['evaluation_count'] > 0 && $e['monitoring_count'] === 0);
        } elseif ($evalStatus === 'none') {
            $mapped = $mapped->filter(fn ($e) => $e['evaluation_count'] === 0);
        }

        $mapped = $mapped->map(function ($emp) use ($evalStatus) {
            $evals = $emp['evaluations'];
            $displayEval = $emp['latest_evaluation'];

            if ($evalStatus === 'unacknowledged') {
                $displayEval = $evals->first(fn (EmployeeEvaluation $ev) => (bool) ($ev->requires_acknowledgement ?? true) && is_null($ev->acknowledged_at)) ?? $displayEval;
            } elseif ($evalStatus === 'monitoring') {
                $displayEval = $evals->first(fn (EmployeeEvaluation $ev) => $ev->status === EmployeeEvaluation::STATUS_MONITORING) ?? $displayEval;
            } elseif ($evalStatus === 'acknowledged') {
                $displayEval = $evals->first(fn (EmployeeEvaluation $ev) => ! is_null($ev->acknowledged_at)) ?? $displayEval;
            } elseif ($evalStatus === 'resolved') {
                $displayEval = $evals->first(fn (EmployeeEvaluation $ev) => $ev->status === EmployeeEvaluation::STATUS_RESOLVED) ?? $displayEval;
            }

            $emp['display_evaluation'] = $displayEval;

            return $emp;
        });

        // Sort: unit name then employee name A-Z
        $sorted = $mapped->sort(function ($a, $b) {
            $uCmp = strcmp((string) ($a['unit_name'] ?? ''), (string) ($b['unit_name'] ?? ''));
            if ($uCmp !== 0) {
                return $uCmp;
            }
            return strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        })->values();

        // Paginate
        $isMobile = function_exists('is_mobile_ui') && is_mobile_ui();
        $perPageRaw = $request->query('per_page', $isMobile ? 20 : 50);
        $total = $sorted->count();
        $perPage = $perPageRaw === 'all'
            ? max($total, 1)
            : (in_array((int) $perPageRaw, [10, 20, 25, 50, 100, 500], true) ? (int) $perPageRaw : ($isMobile ? 20 : 50));
        $page = max(1, (int) $request->query('page', 1));

        $items = $sorted->slice(($page - 1) * $perPage, $perPage)->values();
        $employees = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return mobile_view('employee-evaluations.index', [
            'employees' => $employees,
            'schoolUnits' => $schoolUnits,
            'positions' => $positions,
            'position' => $position,
            'evalStatus' => $evalStatus,
            'stats' => $stats,
            'statuses' => EmployeeEvaluation::STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_unit_id' => 'required|integer|exists:school_units,id',
            'employee_id' => 'required|integer',
            'central_employee_id' => 'nullable|integer|exists:central_employees,id',
            'employee_name' => 'required|string|max:255',
            'employee_niy' => 'nullable|string|max:64',
            'employee_email' => 'nullable|email|max:255',
            'evaluation_date' => 'required|date',
            'case_title' => 'required|string|max:5000',
            'evaluation_result' => 'required|string|max:10000',
            'follow_up' => 'required|string|max:10000',
            'status' => 'nullable|in:monitoring,resolved',
        ]);

        $requiresAck = $request->boolean('requires_acknowledgement', false);

        $evaluation = EmployeeEvaluation::create([
            'school_unit_id' => (int) $validated['school_unit_id'],
            'employee_id' => (int) $validated['employee_id'],
            'central_employee_id' => ! empty($validated['central_employee_id']) ? (int) $validated['central_employee_id'] : null,
            'employee_name' => trim($validated['employee_name']),
            'employee_niy' => $validated['employee_niy'] ? trim($validated['employee_niy']) : null,
            'employee_email' => $validated['employee_email'] ? trim($validated['employee_email']) : null,
            'evaluation_date' => $validated['evaluation_date'],
            'case_title' => trim($validated['case_title']),
            'evaluation_result' => trim($validated['evaluation_result']),
            'follow_up' => trim($validated['follow_up']),
            'status' => $validated['status'] ?? EmployeeEvaluation::STATUS_MONITORING,
            'requires_acknowledgement' => $requiresAck,
            'acknowledged_at' => null,
            'acknowledged_by_name' => null,
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        if ($requiresAck) {
            $synced = $this->pushToUnit($evaluation, 'upsert');
            $msg = $synced
                ? 'Hasil pembinaan pegawai berhasil disimpan dan dikirim ke portal unit pegawai.'
                : 'Hasil pembinaan pegawai berhasil disimpan (portal unit akan menyinkronkan otomatis).';
        } else {
            $msg = 'Arsip hasil pembinaan tanggal ' . $evaluation->evaluation_date?->translatedFormat('d M Y') . ' berhasil disimpan tanpa popup.';
        }

        return redirect()
            ->back()
            ->with('success', $msg);
    }

    public function update(Request $request, EmployeeEvaluation $evaluation)
    {
        $validated = $request->validate([
            'evaluation_date' => 'required|date',
            'case_title' => 'required|string|max:5000',
            'evaluation_result' => 'required|string|max:10000',
            'follow_up' => 'required|string|max:10000',
            'status' => 'required|in:monitoring,resolved',
        ]);

        $requiresAck = $request->boolean('requires_acknowledgement', false);

        $payload = [
            'evaluation_date' => $validated['evaluation_date'],
            'case_title' => trim($validated['case_title']),
            'evaluation_result' => trim($validated['evaluation_result']),
            'follow_up' => trim($validated['follow_up']),
            'status' => $validated['status'],
            'requires_acknowledgement' => $requiresAck,
            'updated_by' => auth()->id(),
        ];

        if (! $requiresAck) {
            $payload['acknowledged_at'] = null;
            $payload['acknowledged_by_name'] = null;
        } elseif ($request->boolean('reset_acknowledgement')) {
            $payload['acknowledged_at'] = null;
            $payload['acknowledged_by_name'] = null;
        }

        $evaluation->update($payload);
        $evaluation->load('creator');
        $this->pushToUnit($evaluation, $requiresAck ? 'upsert' : 'delete');

        return redirect()
            ->back()
            ->with('success', 'Catatan evaluasi pegawai berhasil diperbarui.');
    }

    public function archive(EmployeeEvaluation $evaluation)
    {
        $evaluation->update([
            'requires_acknowledgement' => false,
            'acknowledged_at' => null,
            'acknowledged_by_name' => null,
            'updated_by' => auth()->id(),
        ]);

        $this->pushToUnit($evaluation, 'delete');

        return redirect()
            ->back()
            ->with('success', 'Catatan pembinaan diubah menjadi Arsip (tanpa popup).');
    }

    public function destroy(Request $request, EmployeeEvaluation $evaluation)
    {
        $this->pushToUnit($evaluation, 'delete');
        $evaluation->delete();

        return redirect()
            ->back()
            ->with('success', 'Catatan evaluasi pegawai berhasil dihapus.');
    }

    public function exportPdf(int $unitId, int $employeeId)
    {
        $unit = SchoolUnit::findOrFail($unitId);
        $rawEmployees = $this->excludeMutatedOut($this->unitService->getAllEmployees());

        $employee = collect($rawEmployees)->first(function ($emp) use ($unitId, $employeeId) {
            $isLinkedCentral = ! empty($emp['is_linked_unit_employee']) && ! empty($emp['linked_school_unit_id']);
            $effUnitId = (int) ($isLinkedCentral ? $emp['linked_school_unit_id'] : ($emp['unit_id'] ?? 0));
            $effEmpId = (int) ($isLinkedCentral ? $emp['linked_employee_id'] : ($emp['id'] ?? 0));
            return $effUnitId === $unitId && $effEmpId === $employeeId;
        });

        $emailKey = ! empty($employee['email']) ? strtolower(trim((string) $employee['email'])) : null;

        $evaluations = EmployeeEvaluation::with(['creator', 'schoolUnit'])
            ->where(function ($q) use ($unitId, $employeeId, $employee, $emailKey) {
                $q->where(function ($sub) use ($unitId, $employeeId) {
                    $sub->where('school_unit_id', $unitId)->where('employee_id', $employeeId);
                });
                if (! empty($employee['is_central'])) {
                    $q->orWhere('central_employee_id', $employeeId);
                }
                if ($emailKey) {
                    $q->orWhereRaw('LOWER(TRIM(employee_email)) = ?', [$emailKey]);
                }
            })
            ->orderByDesc('evaluation_date')
            ->orderByDesc('id')
            ->get();

        $employeeName = $employee['name'] ?? ($evaluations->first()->employee_name ?? ('Pegawai #' . $employeeId));
        $employeeNiy = $employee['niy'] ?? ($evaluations->first()->employee_niy ?? '-');
        $employeePosition = $employee['position'] ?? ($employee['employee_type']['name'] ?? '-');

        $pdf = Pdf::loadView('employee-evaluations.pdf', [
            'unit' => $unit,
            'employeeName' => $employeeName,
            'employeeNiy' => $employeeNiy,
            'employeePosition' => $employeePosition,
            'evaluations' => $evaluations,
            'printedAt' => now(),
        ])->setPaper('a4', 'portrait');

        $slug = str()->slug($employeeName);
        return $pdf->stream("evaluasi-pegawai-{$slug}.pdf");
    }

    protected function pushToUnit(EmployeeEvaluation $evaluation, string $action = 'upsert'): bool
    {
        $targetUnitId = (int) $evaluation->school_unit_id;
        $targetEmployeeId = (int) $evaluation->employee_id;

        $unit = SchoolUnit::find($targetUnitId);
        if ($unit && ! $unit->isExternal() && $evaluation->central_employee_id) {
            $central = CentralEmployee::find($evaluation->central_employee_id);
            if ($central && $central->linked_school_unit_id && $central->linked_employee_id) {
                $targetUnitId = (int) $central->linked_school_unit_id;
                $targetEmployeeId = (int) $central->linked_employee_id;
                $unit = SchoolUnit::find($targetUnitId);
            }
        }

        if (! $unit || ! $unit->isExternal() || empty($unit->api_url)) {
            return false;
        }

        $evaluation->loadMissing('creator');

        try {
            $response = Http::timeout(6)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->post(rtrim($unit->api_url, '/') . '/sync/employee-evaluations', [
                'action' => $action,
                'hrd_evaluation_id' => $evaluation->id,
                'employee_id' => $targetEmployeeId,
                'employee_email' => $evaluation->employee_email,
                'evaluation_date' => $evaluation->evaluation_date?->format('Y-m-d'),
                'case_title' => $evaluation->case_title,
                'evaluation_result' => $evaluation->evaluation_result,
                'follow_up' => $evaluation->follow_up,
                'status' => $evaluation->status,
                'creator_name' => $evaluation->creator->name ?? 'HRD',
                'acknowledged_at' => $evaluation->acknowledged_at?->toIso8601String(),
                'acknowledged_by_name' => $evaluation->acknowledged_by_name,
            ]);

            if ($response->successful()) {
                if ($action === 'upsert') {
                    $evaluation->forceFill(['synced_to_unit_at' => now()])->saveQuietly();
                }
                return true;
            }

            Log::warning("Failed pushing evaluation #{$evaluation->id} ({$action}) to unit {$unit->name}: HTTP " . $response->status());
        } catch (\Throwable $e) {
            Log::warning("Error pushing evaluation #{$evaluation->id} ({$action}) to unit {$unit->name}: " . $e->getMessage());
        }

        return false;
    }

    protected function excludeMutatedOut(array $employees): array
    {
        $mutatedOutKeys = EmployeeMutation::query()
            ->get(['from_school_unit_id', 'from_employee_id'])
            ->map(fn ($m) => $m->from_school_unit_id . '-' . $m->from_employee_id)
            ->flip();

        return array_values(array_filter($employees, function ($emp) use ($mutatedOutKeys) {
            if (! empty($emp['is_central'])) {
                return true;
            }
            $key = ($emp['unit_id'] ?? '') . '-' . ($emp['id'] ?? '');
            if ($mutatedOutKeys->has($key)) {
                return false;
            }

            $status = strtolower(trim((string) ($emp['status'] ?? 'active')));
            if (in_array($status, ['inactive', 'nonaktif', '0', 'false'], true)
                && str_starts_with(trim((string) ($emp['notes'] ?? '')), '[Mutasi] Dipindahkan')) {
                return false;
            }

            return true;
        }));
    }
}
