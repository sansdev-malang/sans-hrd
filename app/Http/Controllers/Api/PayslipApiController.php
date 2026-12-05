<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployeeMutation;
use App\Models\Payslip;
use App\Models\SchoolUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PayslipApiController extends Controller
{
    public function index(Request $request)
    {
        $unitCode = $request->query('unit_id') ?? $request->query('school_unit_id'); // e.g., 'smp' or 'sd'
        
        if (!$unitCode) {
            return response()->json(['error' => 'Missing unit_id or school_unit_id parameter'], 400);
        }

        // Map short code to actual name in DB
        $unitName = $unitCode;
        if (strtolower($unitCode) === 'sd') $unitName = 'SD';
        elseif (strtolower($unitCode) === 'smp') $unitName = 'SMP';
        elseif (strtolower($unitCode) === 'paud') $unitName = 'PAUD';

        $unit = SchoolUnit::where('name', $unitName)->orWhere('id', $unitCode)->first();
        if (!$unit) {
            return response()->json(['error' => 'Invalid unit_id: ' . $unitCode], 400);
        }

        $cutoffDate = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
        $today = \Carbon\Carbon::now();
        $defaultPeriod = $today->day > $cutoffDate
            ? $today->format('Y-m')
            : $today->copy()->subMonth()->format('Y-m');

        $month = $request->query('month', $defaultPeriod);

        $payslips = Payslip::where('school_unit_id', $unit->id)
            ->where('period', $month)
            ->get();

        $formatted = $payslips->map(function ($p) {
            return [
                'employee_id' => $p->employee_id,
                'period' => $p->period,
                'file_url' => $p->file_path ? url(Storage::url($p->file_path)) : null,
                'original_filename' => $p->original_filename,
                'attachment_url' => $p->attachment_path ? url(Storage::url($p->attachment_path)) : null,
                'original_attachment_name' => $p->original_attachment_name,
            ];
        })->keyBy('employee_id');

        // Bridge historical payslips for employees who mutated into this unit from another unit
        $mutationsIntoUnit = EmployeeMutation::where('to_school_unit_id', $unit->id)
            ->orderByDesc('mutation_date')
            ->orderByDesc('id')
            ->get();

        if ($mutationsIntoUnit->isNotEmpty()) {
            $allMutations = EmployeeMutation::orderByDesc('mutation_date')
                ->orderByDesc('id')
                ->get()
                ->groupBy(fn ($m) => $m->to_school_unit_id . ':' . $m->to_employee_id);

            $periodPayslips = Payslip::where('period', $month)
                ->get()
                ->keyBy(fn ($p) => $p->school_unit_id . ':' . $p->employee_id);

            foreach ($mutationsIntoUnit as $mut) {
                $targetEmpId = $mut->to_employee_id;
                if ($formatted->has($targetEmpId)) {
                    continue;
                }

                // Walk backward through mutation chain in case an employee mutated multiple times
                $currUnitId = $mut->from_school_unit_id;
                $currEmpId = $mut->from_employee_id;
                $visited = [$unit->id . ':' . $targetEmpId => true];
                $foundSlip = null;

                while ($currUnitId && $currEmpId) {
                    $key = $currUnitId . ':' . $currEmpId;
                    if (isset($visited[$key])) {
                        break;
                    }
                    $visited[$key] = true;

                    if ($periodPayslips->has($key)) {
                        $foundSlip = $periodPayslips->get($key);
                        break;
                    }

                    $prevMut = $allMutations->get($key)?->first();
                    if (!$prevMut) {
                        break;
                    }
                    $currUnitId = $prevMut->from_school_unit_id;
                    $currEmpId = $prevMut->from_employee_id;
                }

                if ($foundSlip) {
                    $formatted->put($targetEmpId, [
                        'employee_id' => $targetEmpId,
                        'period' => $foundSlip->period,
                        'file_url' => $foundSlip->file_path ? url(Storage::url($foundSlip->file_path)) : null,
                        'original_filename' => $foundSlip->original_filename,
                        'attachment_url' => $foundSlip->attachment_path ? url(Storage::url($foundSlip->attachment_path)) : null,
                        'original_attachment_name' => $foundSlip->original_attachment_name,
                    ]);
                }
            }
        }

        $globalNote = \App\Models\Setting::get('payslip_global_note', '');
        $periodNote = \App\Models\Setting::get("payslip_note_{$month}", '');

        return response()->json([
            'data' => $formatted,
            'global_note' => $globalNote,
            'period_note' => $periodNote,
        ]);
    }
}
