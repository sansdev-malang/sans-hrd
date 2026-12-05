<?php

namespace App\Services;

use App\Models\CentralEmployee;
use App\Models\LeaveRequest;
use App\Models\SchoolUnit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CrossUnitLeaveSyncService
{
    public function __construct(
        protected SchoolUnitService $unitService
    ) {}

    /**
     * Resolve all active canonical unit contexts belonging to the given User.
     * Supports multi-unit leaders (e.g. Kepala Sekolah SD & SMP) using a single login account.
     */
    public function resolveUserContexts(User $user): Collection
    {
        $anchorPairs = [];
        $anchorEmails = [];
        $anchorNiys = [];

        if (!empty($user->email)) {
            $anchorEmails[] = strtolower(trim($user->email));
        }

        if ($user->central_employee_id) {
            $primaryCentral = CentralEmployee::with(['diplomas', 'schoolUnit', 'linkedSchoolUnit'])
                ->find($user->central_employee_id);
            if ($primaryCentral) {
                $this->collectAnchorsFromCentral($primaryCentral, $anchorPairs, $anchorEmails, $anchorNiys);
            }
        }

        if ($user->linked_school_unit_id && $user->linked_employee_id) {
            $anchorPairs[] = [
                'unit_id' => (int) $user->linked_school_unit_id,
                'employee_id' => (int) $user->linked_employee_id,
            ];
        }

        return $this->matchCanonicalContexts($anchorPairs, $anchorEmails, $anchorNiys);
    }

    /**
     * Find all canonical sibling unit contexts for a given (unit_id, employee_id), excluding origin unit.
     */
    public function findSiblingContexts(int $originUnitId, int $originEmployeeId): Collection
    {
        $anchorPairs = [[
            'unit_id' => $originUnitId,
            'employee_id' => $originEmployeeId,
        ]];
        $anchorEmails = [];
        $anchorNiys = [];

        // Check CentralEmployee links involving this origin record
        $centralLinks = CentralEmployee::with('schoolUnit')
            ->where(function ($q) use ($originUnitId, $originEmployeeId) {
                $q->where(function ($q1) use ($originUnitId, $originEmployeeId) {
                    $q1->where('school_unit_id', $originUnitId)->where('id', $originEmployeeId);
                })->orWhere(function ($q2) use ($originUnitId, $originEmployeeId) {
                    $q2->where('linked_school_unit_id', $originUnitId)->where('linked_employee_id', $originEmployeeId);
                });
            })
            ->get();

        foreach ($centralLinks as $cl) {
            $this->collectAnchorsFromCentral($cl, $anchorPairs, $anchorEmails, $anchorNiys);
        }

        // Also enrich email & NIY from the origin employee record itself
        $allEmployees = collect($this->unitService->getAllEmployees());
        $originEmp = $allEmployees->first(function ($e) use ($originUnitId, $originEmployeeId) {
            return (int) ($e['unit_id'] ?? 0) === $originUnitId
                && (int) ($e['id'] ?? 0) === $originEmployeeId
                && empty($e['is_linked_unit_employee']);
        });

        if ($originEmp) {
            $this->pushAnchorValues($originEmp, $anchorEmails, $anchorNiys);
        }

        return $this->matchCanonicalContexts($anchorPairs, $anchorEmails, $anchorNiys)
            ->filter(fn ($ctx) => (int) $ctx['unit_id'] !== $originUnitId)
            ->values();
    }

    /**
     * Propagate a LeaveRequest created/updated in one unit to all sibling units of the same person.
     */
    public function syncLeaveToSiblings(LeaveRequest $originLeave): int
    {
        $siblings = $this->findSiblingContexts(
            (int) $originLeave->school_unit_id,
            (int) $originLeave->employee_id
        );

        if ($siblings->isEmpty()) {
            return 0;
        }

        if (empty($originLeave->sync_group_key)) {
            $originLeave->sync_group_key = 'grp_' . Str::uuid();
            $originLeave->saveQuietly();
        }

        $unitMap = SchoolUnit::where('is_active', true)->get()->keyBy('id');
        $startStr = $originLeave->start_date ? Carbon::parse($originLeave->start_date)->format('Y-m-d') : null;
        $endStr = $originLeave->end_date ? Carbon::parse($originLeave->end_date)->format('Y-m-d') : null;
        $syncedCount = 0;

        foreach ($siblings as $sib) {
            $sibUnitId = (int) $sib['unit_id'];
            $sibEmpId = (int) $sib['employee_id'];
            $sibUnit = $unitMap->get($sibUnitId);
            if (!$sibUnit) {
                continue;
            }

            $sibLeave = LeaveRequest::where('sync_group_key', $originLeave->sync_group_key)
                ->where('school_unit_id', $sibUnitId)
                ->first();

            if (!$sibLeave && $startStr && $endStr) {
                $sibLeave = LeaveRequest::where('school_unit_id', $sibUnitId)
                    ->where('employee_id', $sibEmpId)
                    ->whereDate('start_date', $startStr)
                    ->whereDate('end_date', $endStr)
                    ->where('type', $originLeave->type_name)
                    ->first();
            }

            $remoteLeaveId = $sibLeave?->remote_leave_id;

            if ($sibUnit->isExternal()) {
                if (!$remoteLeaveId) {
                    $remoteLeaveId = $this->pushCreateToUnit(
                        $sibUnit,
                        $sibEmpId,
                        $originLeave->type_name,
                        $originLeave->status_code ?? 'I',
                        $startStr,
                        $endStr,
                        $originLeave->reason ?: '-',
                        $originLeave->status,
                        $originLeave->notes,
                        $originLeave->attachment
                    );
                } else {
                    $this->pushDecisionToUnit($sibUnit, $remoteLeaveId, [
                        'status' => $originLeave->status,
                        'notes' => $originLeave->notes ?? 'Disinkronkan lintas unit HRD',
                        'type' => $originLeave->type_name,
                        'start_date' => $startStr,
                        'end_date' => $endStr,
                        'processed_by' => 'Sinkronisasi Lintas Unit',
                    ]);
                }
            }

            $attributes = [
                'sync_group_key' => $originLeave->sync_group_key,
                'school_unit_id' => $sibUnitId,
                'employee_id' => $sibEmpId,
                'remote_leave_id' => $remoteLeaveId,
                'type' => $originLeave->type_name,
                'status_code' => $originLeave->status_code ?? 'I',
                'start_date' => $startStr,
                'end_date' => $endStr,
                'reason' => $originLeave->getRawOriginal('reason') ?? $originLeave->reason,
                'attachment' => $originLeave->getRawOriginal('attachment'),
                'status' => $originLeave->status,
                'notes' => $originLeave->notes,
                'gets_presence_bonus' => (bool) $originLeave->gets_presence_bonus,
                'requires_attendance' => (bool) $originLeave->requires_attendance,
                'requires_approval' => (bool) $originLeave->requires_approval,
            ];

            if ($sibLeave) {
                $sibLeave->update($attributes);
            } else {
                LeaveRequest::create($attributes);
            }

            $syncedCount++;
        }

        return $syncedCount;
    }

    /**
     * Propagate HRD approval/rejection/update/deletion across all sibling leaves in a sync group.
     */
    public function propagateDecisionToGroup(LeaveRequest $originLeave, array $decisionData = [], string $action = 'update'): void
    {
        if (empty($originLeave->sync_group_key)) {
            return;
        }

        $siblings = LeaveRequest::where('sync_group_key', $originLeave->sync_group_key)
            ->where('id', '!=', $originLeave->id)
            ->get();

        if ($siblings->isEmpty()) {
            return;
        }

        $unitMap = SchoolUnit::where('is_active', true)->get()->keyBy('id');

        foreach ($siblings as $sibLeave) {
            $sibUnit = $unitMap->get($sibLeave->school_unit_id);

            if ($action === 'delete') {
                if ($sibUnit && $sibUnit->isExternal() && $sibLeave->remote_leave_id) {
                    $this->pushDecisionToUnit($sibUnit, $sibLeave->remote_leave_id, [
                        'action' => 'delete',
                        'status' => 'Rejected',
                        'notes' => 'Dihapus sinkron oleh HRD Pusat.',
                        'processed_by' => auth()->user()?->name ? (auth()->user()->name . ' (HRD Pusat)') : 'HRD Pusat',
                    ]);
                }
                $sibLeave->delete();
                continue;
            }

            if ($sibUnit && $sibUnit->isExternal() && $sibLeave->remote_leave_id) {
                $payload = array_filter([
                    'status' => $decisionData['status'] ?? $originLeave->status,
                    'notes' => $decisionData['notes'] ?? ($originLeave->notes ?? ''),
                    'type' => $decisionData['type'] ?? null,
                    'start_date' => $decisionData['start_date'] ?? null,
                    'end_date' => $decisionData['end_date'] ?? null,
                    'processed_by' => $decisionData['processed_by'] ?? (auth()->user()?->name ? (auth()->user()->name . ' (HRD Pusat)') : 'HRD Pusat'),
                ], fn ($v) => $v !== null);

                $this->pushDecisionToUnit($sibUnit, $sibLeave->remote_leave_id, $payload);
            }

            $localUpdate = [
                'status' => $decisionData['status'] ?? $originLeave->status,
                'notes' => $decisionData['notes'] ?? $originLeave->notes,
            ];
            foreach (['type', 'status_code', 'gets_presence_bonus', 'start_date', 'end_date'] as $field) {
                if (array_key_exists($field, $decisionData) && $decisionData[$field] !== null) {
                    $localUpdate[$field] = $decisionData[$field];
                }
            }
            $sibLeave->update($localUpdate);
        }
    }

    public function pushCreateToUnit(
        SchoolUnit $unit,
        int $employeeId,
        string $type,
        string $statusCode,
        ?string $startDate,
        ?string $endDate,
        string $reason,
        string $status,
        ?string $notes = null,
        ?string $attachmentUrl = null
    ): ?int {
        try {
            $response = Http::timeout(5)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->post(rtrim($unit->api_url, '/') . '/leave-requests/from-hrd', [
                'employee_id' => $employeeId,
                'type' => $type,
                'status_code' => $statusCode,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'reason' => $reason,
                'status' => $status,
                'notes' => $notes,
                'attachment_url' => $attachmentUrl,
            ]);

            if ($response->successful()) {
                return $response->json('leave_id') ? (int) $response->json('leave_id') : null;
            }

            Log::warning("Gagal sync pengajuan cuti ke SIM Unit {$unit->name}: " . $response->body());
        } catch (\Throwable $e) {
            Log::error("Error mirror pengajuan cuti ke unit {$unit->name}: " . $e->getMessage());
        }

        return null;
    }

    public function pushDecisionToUnit(SchoolUnit $unit, int $remoteLeaveId, array $payload): bool
    {
        try {
            $response = Http::timeout(5)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->post(rtrim($unit->api_url, '/') . '/leave-requests/decision', array_merge([
                'leave_id' => $remoteLeaveId,
            ], $payload));

            if ($response->successful()) {
                return true;
            }

            Log::warning("Gagal sync keputusan izin ke SIM Unit {$unit->name}: " . $response->body());
        } catch (\Throwable $e) {
            Log::error("Error sync keputusan izin ke unit {$unit->name}: " . $e->getMessage());
        }

        return false;
    }

    protected function collectAnchorsFromCentral(CentralEmployee $central, array &$pairs, array &$emails, array &$niys): void
    {
        if ($central->isLinkedUnitEmployee()) {
            $pairs[] = [
                'unit_id' => (int) $central->linked_school_unit_id,
                'employee_id' => (int) $central->linked_employee_id,
            ];
        } else {
            $pairs[] = [
                'unit_id' => (int) $central->school_unit_id,
                'employee_id' => (int) $central->id,
                'is_central' => true,
            ];
        }

        if (!empty($central->email)) {
            $emails[] = strtolower(trim($central->email));
        }
        if (!empty($central->niy) && trim($central->niy) !== '-') {
            $niys[] = trim($central->niy);
        }
    }

    protected function pushAnchorValues(array $emp, array &$emails, array &$niys): void
    {
        if (!empty($emp['email'])) {
            $emails[] = strtolower(trim((string) $emp['email']));
        }
        if (!empty($emp['niy']) && trim((string) $emp['niy']) !== '-') {
            $niys[] = trim((string) $emp['niy']);
        }
    }

    protected function matchCanonicalContexts(array $anchorPairs, array $anchorEmails, array $anchorNiys): Collection
    {
        $emails = array_values(array_unique(array_filter($anchorEmails)));
        $niys = array_values(array_unique(array_filter($anchorNiys)));
        $all = collect($this->unitService->getAllEmployees());
        $unitsById = SchoolUnit::where('is_active', true)->get()->keyBy('id');

        // Also enrich NIY / Email from any explicit anchor pairs if not yet collected
        foreach ($anchorPairs as $pair) {
            $found = $all->first(fn ($e) => empty($e['is_linked_unit_employee'])
                && (int) ($e['unit_id'] ?? 0) === (int) $pair['unit_id']
                && (int) ($e['id'] ?? 0) === (int) $pair['employee_id']);
            if ($found) {
                $this->pushAnchorValues($found, $emails, $niys);
            }
        }
        $emails = array_values(array_unique(array_filter($emails)));
        $niys = array_values(array_unique(array_filter($niys)));

        $pairSet = [];
        foreach ($anchorPairs as $pair) {
            $pairSet[((int) $pair['unit_id']) . ':' . ((int) $pair['employee_id'])] = true;
        }

        $matched = collect();
        foreach ($all as $emp) {
            if (!empty($emp['is_linked_unit_employee'])) {
                continue;
            }

            $uId = (int) ($emp['unit_id'] ?? 0);
            $eId = (int) ($emp['id'] ?? 0);
            if ($uId <= 0 || $eId <= 0) {
                continue;
            }

            $key = $uId . ':' . $eId;
            $isExplicit = isset($pairSet[$key]);

            $statusStr = strtolower(trim((string) ($emp['status'] ?? 'active')));
            if (!$isExplicit && in_array($statusStr, ['inactive', 'nonaktif', '0', 'false'], true)) {
                continue;
            }

            $empEmail = !empty($emp['email']) ? strtolower(trim((string) $emp['email'])) : null;
            $empNiy = (!empty($emp['niy']) && trim((string) $emp['niy']) !== '-') ? trim((string) $emp['niy']) : null;

            $matches = $isExplicit
                || ($empEmail && in_array($empEmail, $emails, true))
                || ($empNiy && in_array($empNiy, $niys, true));

            if (!$matches) {
                continue;
            }

            if ($matched->has($key)) {
                continue;
            }

            $unitObj = $unitsById->get($uId);
            $matched->put($key, [
                'unit_id' => $uId,
                'unit_name' => $unitObj?->name ?? ($emp['unit_name'] ?? 'UNIT'),
                'unit_code' => strtoupper((string) ($unitObj?->code ?: $unitObj?->name ?: ($emp['unit'] ?? 'UNIT'))),
                'employee_id' => $eId,
                'is_central' => !empty($emp['is_central']),
                'central_employee_id' => !empty($emp['is_central']) ? $eId : null,
                'position' => $emp['position'] ?? ($emp['employee_type']['name'] ?? 'Pimpinan'),
                'zkteco_uid' => $emp['zkteco_uid'] ?? null,
                'raw_employee' => $emp,
            ]);
        }

        return $matched->values()->sortBy('unit_id')->values();
    }
}
