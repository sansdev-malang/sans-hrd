<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployeeEvaluation;
use App\Models\SchoolUnit;
use Carbon\Carbon;
use Illuminate\Http\Request;

class EvaluationSyncApiController extends Controller
{
    /**
     * Pull evaluation notes for a school unit / specific employee (used by unit portals as self-healing sync).
     */
    public function index(Request $request)
    {
        $unitCode = $request->query('unit_id') ?? $request->query('school_unit_id');
        if (! $unitCode) {
            return response()->json(['error' => 'Missing unit_id or school_unit_id parameter'], 400);
        }

        $unitName = $unitCode;
        if (strtolower((string) $unitCode) === 'sd') $unitName = 'SD';
        elseif (strtolower((string) $unitCode) === 'smp') $unitName = 'SMP';
        elseif (strtolower((string) $unitCode) === 'paud') $unitName = 'PAUD';

        $unit = SchoolUnit::where('name', $unitName)->orWhere('id', $unitCode)->first();
        if (! $unit) {
            return response()->json(['error' => 'Invalid unit'], 404);
        }

        $query = EmployeeEvaluation::with('creator')
            ->where('school_unit_id', $unit->id)
            ->where('requires_acknowledgement', true);

        if ($request->filled('employee_id')) {
            $query->where('employee_id', (int) $request->query('employee_id'));
        }

        if ($request->boolean('pending_only')) {
            $query->whereNull('acknowledged_at');
        }

        $rows = $query->orderByDesc('evaluation_date')->orderByDesc('id')->get()->map(function (EmployeeEvaluation $ev) {
            return [
                'hrd_evaluation_id' => $ev->id,
                'employee_id' => (int) $ev->employee_id,
                'employee_email' => $ev->employee_email,
                'evaluation_date' => $ev->evaluation_date?->format('Y-m-d'),
                'case_title' => $ev->case_title,
                'evaluation_result' => $ev->evaluation_result,
                'follow_up' => $ev->follow_up,
                'status' => $ev->status,
                'requires_acknowledgement' => (bool) $ev->requires_acknowledgement,
                'creator_name' => $ev->creator->name ?? 'HRD',
                'acknowledged_at' => $ev->acknowledged_at?->toIso8601String(),
                'acknowledged_by_name' => $ev->acknowledged_by_name,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    /**
     * Receive employee acknowledgement ("Paham & Setuju") from a unit portal.
     */
    public function acknowledge(Request $request)
    {
        $validated = $request->validate([
            'hrd_evaluation_id' => 'required|integer|exists:employee_evaluations,id',
            'employee_id' => 'nullable|integer',
            'acknowledged_at' => 'nullable|date',
            'acknowledged_by_name' => 'nullable|string|max:255',
        ]);

        $evaluation = EmployeeEvaluation::findOrFail((int) $validated['hrd_evaluation_id']);

        if (! empty($validated['employee_id']) && (int) $evaluation->employee_id !== (int) $validated['employee_id']) {
            $verifiedUnit = $request->get('verified_unit');
            $linkedMatch = false;
            if ($evaluation->central_employee_id && $verifiedUnit) {
                $central = \App\Models\CentralEmployee::find($evaluation->central_employee_id);
                if ($central
                    && (int) $central->linked_school_unit_id === (int) $verifiedUnit->id
                    && (int) $central->linked_employee_id === (int) $validated['employee_id']) {
                    $linkedMatch = true;
                }
            }
            if (! $linkedMatch) {
                return response()->json(['success' => false, 'message' => 'Employee mismatch'], 422);
            }
        }

        $ackTime = ! empty($validated['acknowledged_at'])
            ? Carbon::parse($validated['acknowledged_at'])
            : now();

        if (! $evaluation->acknowledged_at) {
            $evaluation->update([
                'acknowledged_at' => $ackTime,
                'acknowledged_by_name' => $validated['acknowledged_by_name'] ?? $evaluation->employee_name,
                'synced_to_unit_at' => $evaluation->synced_to_unit_at ?? now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Acknowledgement recorded.',
            'acknowledged_at' => $evaluation->acknowledged_at?->toIso8601String(),
        ]);
    }
}
