<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployeeMutation;
use App\Models\Payslip;
use App\Models\SchoolUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        $globalNote = (string) (\App\Models\Setting::get('payslip_global_note', '') ?? '');

        if ($request->filled('year') && $request->filled('employee_id')) {
            return $this->employeeYearlyResponse(
                $unit,
                (int) $request->query('employee_id'),
                (int) $request->query('year', substr($defaultPeriod, 0, 4)),
                $defaultPeriod,
                $globalNote
            );
        }

        $month = $request->query('month', $defaultPeriod);

        $mutatedOutIdsForMonth = EmployeeMutation::where('from_school_unit_id', $unit->id)
            ->get(['from_employee_id', 'mutation_date'])
            ->filter(function ($m) use ($month) {
                if (!$m->mutation_date) {
                    return true;
                }
                return $month >= $m->mutation_date->format('Y-m');
            })
            ->pluck('from_employee_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $payslips = Payslip::where('school_unit_id', $unit->id)
            ->where('period', $month)
            ->get()
            ->reject(fn ($p) => $mutatedOutIdsForMonth->has((int) $p->employee_id));

        $formatted = $payslips->map(fn ($p) => $this->formatPayslip($p, $p->employee_id))->keyBy('employee_id');

        // Bridge historical payslips for employees who mutated into this unit from another unit
        $mutationsIntoUnit = EmployeeMutation::where('to_school_unit_id', $unit->id)
            ->orderByDesc('mutation_date')
            ->orderByDesc('id')
            ->get();

        if ($mutationsIntoUnit->isNotEmpty()) {
            $allMutations = $this->mutationsByTarget();

            $periodPayslips = Payslip::where('period', $month)
                ->get()
                ->keyBy(fn ($p) => $p->school_unit_id . ':' . $p->employee_id);

            foreach ($mutationsIntoUnit as $mut) {
                $targetEmpId = $mut->to_employee_id;
                if ($formatted->has($targetEmpId)) {
                    continue;
                }

                foreach ($this->resolveEmployeeChain($unit->id, $targetEmpId, $allMutations) as [$chainUnitId, $chainEmpId]) {
                    if ($chainUnitId === $unit->id && $chainEmpId === $targetEmpId) {
                        continue;
                    }
                    $key = $chainUnitId . ':' . $chainEmpId;
                    if ($periodPayslips->has($key)) {
                        $formatted->put($targetEmpId, $this->formatPayslip($periodPayslips->get($key), $targetEmpId));
                        break;
                    }
                }
            }
        }

        $periodNote = (string) (\App\Models\Setting::get("payslip_note_{$month}", '') ?? '');

        return response()->json([
            'data' => $formatted,
            'global_note' => $globalNote,
            'period_note' => $periodNote,
        ]);
    }

    protected function employeeYearlyResponse(SchoolUnit $unit, int $employeeId, int $year, string $defaultPeriod, string $globalNote)
    {
        $allMutations = $this->mutationsByTarget();
        $pairs = $this->resolveEmployeeChain($unit->id, $employeeId, $allMutations);
        $pairPriority = [];
        foreach ($pairs as $idx => [$uId, $eId]) {
            $pairPriority[$uId . ':' . $eId] = $idx;
        }

        $allEmployeeSlips = Payslip::where(function ($q) use ($pairs) {
            foreach ($pairs as [$uId, $eId]) {
                $q->orWhere(function ($sub) use ($uId, $eId) {
                    $sub->where('school_unit_id', $uId)->where('employee_id', $eId);
                });
            }
        })->orderByDesc('period')->get();

        $defaultYear = (int) substr($defaultPeriod, 0, 4);
        $availableYears = $allEmployeeSlips
            ->map(fn ($p) => (int) substr((string) $p->period, 0, 4))
            ->filter(fn ($y) => $y > 2000)
            ->push($defaultYear)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $yearPrefix = sprintf('%04d-', $year);
        $yearSlips = $allEmployeeSlips
            ->filter(fn ($p) => str_starts_with((string) $p->period, $yearPrefix))
            ->sortBy(fn ($p) => $pairPriority[$p->school_unit_id . ':' . $p->employee_id] ?? 999)
            ->unique('period')
            ->sortByDesc('period')
            ->values();

        $formatted = $yearSlips->map(function ($p) use ($employeeId) {
            $item = $this->formatPayslip($p, $employeeId);
            $item['period_note'] = (string) (\App\Models\Setting::get("payslip_note_{$p->period}", '') ?? '');
            return $item;
        })->all();

        return response()->json([
            'mode' => 'employee_year',
            'year' => $year,
            'default_period' => $defaultPeriod,
            'default_period_note' => (string) (\App\Models\Setting::get("payslip_note_{$defaultPeriod}", '') ?? ''),
            'available_years' => $availableYears,
            'global_note' => $globalNote,
            'data' => $formatted,
        ]);
    }

    protected function mutationsByTarget(): Collection
    {
        return EmployeeMutation::orderByDesc('mutation_date')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn ($m) => $m->to_school_unit_id . ':' . $m->to_employee_id);
    }

    protected function resolveEmployeeChain(int $unitId, int $employeeId, Collection $mutationsByTarget): array
    {
        $chain = [[$unitId, $employeeId]];
        $visited = [$unitId . ':' . $employeeId => true];
        $currUnitId = $unitId;
        $currEmpId = $employeeId;

        while (true) {
            $prevMut = $mutationsByTarget->get($currUnitId . ':' . $currEmpId)?->first();
            if (!$prevMut || !$prevMut->from_school_unit_id || !$prevMut->from_employee_id) {
                break;
            }
            $nextKey = $prevMut->from_school_unit_id . ':' . $prevMut->from_employee_id;
            if (isset($visited[$nextKey])) {
                break;
            }
            $visited[$nextKey] = true;
            $chain[] = [(int) $prevMut->from_school_unit_id, (int) $prevMut->from_employee_id];
            $currUnitId = (int) $prevMut->from_school_unit_id;
            $currEmpId = (int) $prevMut->from_employee_id;
        }

        return $chain;
    }

    protected function formatPayslip(Payslip $p, int $targetEmployeeId): array
    {
        return [
            'employee_id' => $targetEmployeeId,
            'period' => $p->period,
            'file_url' => $p->file_path ? url(Storage::url($p->file_path)) : null,
            'original_filename' => $p->original_filename,
            'attachment_url' => $p->attachment_path ? url(Storage::url($p->attachment_path)) : null,
            'original_attachment_name' => $p->original_attachment_name,
        ];
    }
}
