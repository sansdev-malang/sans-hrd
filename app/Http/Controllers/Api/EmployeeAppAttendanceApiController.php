<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AppAttendanceService;
use Illuminate\Http\Request;

class EmployeeAppAttendanceApiController extends Controller
{
    public function __construct(protected AppAttendanceService $appAttendanceService) {}

    public function status(Request $request)
    {
        $validated = $request->validate([
            'school_unit_id' => 'required|integer',
            'employee_id' => 'required|integer',
            'zkteco_uid' => 'nullable|string|max:100',
            'employee_name' => 'nullable|string|max:255',
        ]);

        $data = $this->appAttendanceService->getUnitEmployeeStatus(
            (int) $validated['school_unit_id'],
            (int) $validated['employee_id'],
            $validated['zkteco_uid'] ?? null,
            $validated['employee_name'] ?? null
        );

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function checkInOut(Request $request)
    {
        $validated = $request->validate([
            'school_unit_id' => 'required|integer',
            'employee_id' => 'required|integer',
            'check_type' => 'required|in:in,out',
            'zkteco_uid' => 'nullable|string|max:100',
            'employee_name' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:255',
        ]);

        $result = $this->appAttendanceService->recordUnitEmployeeCheckInOut(
            (int) $validated['school_unit_id'],
            (int) $validated['employee_id'],
            $validated['check_type'],
            $validated['zkteco_uid'] ?? null,
            $validated['employee_name'] ?? null,
            $validated['notes'] ?? null
        );

        if (! $result['ok']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $result['http_status']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => $result['data'],
        ]);
    }
}
