<?php

namespace App\Services;

use App\Models\CentralEmployee;
use App\Models\CentralEmployeeDiploma;
use App\Models\EmployeeDocument;
use App\Models\SchoolUnit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeeDocumentSyncService
{
    public function __construct(
        protected CrossUnitLeaveSyncService $leaveSync,
        protected FileOptimizerService $optimizer,
        protected SchoolUnitService $unitService
    ) {}

    /**
     * Resolve all canonical unit contexts (external or non-linked central) for a target employee.
     */
    public function resolveTargetContexts(int $unitId, int $employeeId, ?string $email = null): Collection
    {
        $unit = SchoolUnit::find($unitId);
        if (! $unit) {
            return collect();
        }

        // If target is linked central row in Yayasan, unwrap to its canonical unit record first
        if (! $unit->isExternal()) {
            $central = CentralEmployee::find($employeeId);
            if ($central && $central->isLinkedUnitEmployee()) {
                $unitId = (int) $central->linked_school_unit_id;
                $employeeId = (int) $central->linked_employee_id;
                $unit = SchoolUnit::find($unitId);
            }
            $email = $email ?: $central?->email;
        }

        if (! $unit) {
            return collect();
        }

        if (! $unit->isExternal()) {
            // Standalone non-linked central employee (Yayasan-only)
            return collect([[
                'unit_id' => (int) $unit->id,
                'employee_id' => (int) $employeeId,
                'central_employee_id' => (int) $employeeId,
                'is_central' => true,
                'email' => $email,
            ]]);
        }

        $siblings = $this->leaveSync->findSiblingContexts($unitId, $employeeId);
        $list = collect([[
            'unit_id' => (int) $unitId,
            'employee_id' => (int) $employeeId,
            'central_employee_id' => null,
            'is_central' => false,
            'email' => $email,
        ]]);

        foreach ($siblings as $sib) {
            $list->push([
                'unit_id' => (int) $sib['unit_id'],
                'employee_id' => (int) $sib['employee_id'],
                'central_employee_id' => $sib['central_employee_id'] ?? null,
                'is_central' => ! empty($sib['is_central']),
                'email' => $sib['raw_employee']['email'] ?? $email,
            ]);
        }

        return $list->unique(fn ($c) => $c['unit_id'] . '-' . $c['employee_id'])->values();
    }

    /**
     * Store a document from HRD admin/pimpinan upload, optimize it, and sync to unit(s).
     */
    public function storeFromHrd(
        SchoolUnit $targetUnit,
        int $targetEmployeeId,
        string $category,
        array $meta,
        ?UploadedFile $file = null,
        ?EmployeeDocument $existingDoc = null,
        string $uploadedBy = 'hrd'
    ): EmployeeDocument {
        $syncUuid = $existingDoc?->sync_uuid ?: ('doc_' . Str::uuid());
        $fileMeta = null;
        if ($file) {
            $fileMeta = $this->optimizer->optimizeAndStoreDocument(
                $file,
                'employee-documents/' . $targetUnit->id . '/' . $targetEmployeeId . '/' . $category,
                $meta['title'] ?? ($meta['level'] ?? $category)
            );
        }

        // Unwrap linked central employee to canonical unit when saving non-linked central vs unit docs
        $effectiveUnit = $targetUnit;
        $effectiveEmpId = $targetEmployeeId;
        $centralId = null;
        $email = $meta['employee_email'] ?? null;

        if (! $targetUnit->isExternal()) {
            $central = CentralEmployee::find($targetEmployeeId);
            $centralId = $central?->id;
            $email = $email ?: $central?->email;
            if ($central && $central->isLinkedUnitEmployee()) {
                $effectiveUnit = SchoolUnit::find($central->linked_school_unit_id) ?? $targetUnit;
                $effectiveEmpId = (int) $central->linked_employee_id;
            }
        }

        // Lookup matching central employee for local cross-referencing if unit employee
        if ($effectiveUnit->isExternal() && ! $centralId) {
            $centralId = CentralEmployee::where('linked_school_unit_id', $effectiveUnit->id)
                ->where('linked_employee_id', $effectiveEmpId)
                ->value('id');
        }

        // SK is strictly scoped to targetUnit; Diploma & Other sync to all linked contexts
        $contexts = ($category === EmployeeDocument::CATEGORY_SK)
            ? collect([[
                'unit_id' => (int) $effectiveUnit->id,
                'employee_id' => (int) $effectiveEmpId,
                'central_employee_id' => $centralId,
                'is_central' => ! $effectiveUnit->isExternal(),
                'email' => $email,
            ]])
            : $this->resolveTargetContexts((int) $effectiveUnit->id, (int) $effectiveEmpId, $email);

        $unitMap = SchoolUnit::where('is_active', true)->get()->keyBy('id');
        $primaryDoc = null;

        foreach ($contexts as $ctx) {
            $ctxUnitId = (int) $ctx['unit_id'];
            $ctxEmpId = (int) $ctx['employee_id'];
            $ctxUnit = $unitMap->get($ctxUnitId);
            if (! $ctxUnit) {
                continue;
            }

            $docQuery = EmployeeDocument::where('school_unit_id', $ctxUnitId)
                ->where('employee_id', $ctxEmpId)
                ->where('category', $category);

            if ($category === EmployeeDocument::CATEGORY_DIPLOMA && ! empty($meta['level'])) {
                $doc = (clone $docQuery)->where('level', $meta['level'])->first();
            } else {
                $doc = (clone $docQuery)->where('sync_uuid', $syncUuid)->first();
            }

            // Copy file cleanly per row if file was uploaded so deletes remain independent
            $rowFilePath = $doc?->file_path;
            $rowOrigName = $doc?->original_filename;
            $rowMime = $doc?->mime_type ?? 'application/pdf';
            $rowSize = $doc?->file_size;

            if ($fileMeta) {
                if ($rowFilePath && Storage::disk('public')->exists($rowFilePath) && $primaryDoc) {
                    Storage::disk('public')->delete($rowFilePath);
                }

                if (! $primaryDoc) {
                    if ($rowFilePath && $rowFilePath !== $fileMeta['path'] && Storage::disk('public')->exists($rowFilePath)) {
                        Storage::disk('public')->delete($rowFilePath);
                    }
                    $rowFilePath = $fileMeta['path'];
                } else {
                    $ext = pathinfo($fileMeta['path'], PATHINFO_EXTENSION) ?: 'pdf';
                    $copyPath = 'employee-documents/' . $ctxUnitId . '/' . $ctxEmpId . '/' . $category . '/' . Str::uuid() . '.' . $ext;
                    Storage::disk('public')->copy($fileMeta['path'], $copyPath);
                    $rowFilePath = $copyPath;
                }
                $rowOrigName = $fileMeta['original_filename'];
                $rowMime = $fileMeta['mime_type'];
                $rowSize = $fileMeta['file_size'];
            }

            if (! $rowFilePath) {
                continue;
            }

            $payload = [
                'sync_uuid' => $syncUuid,
                'school_unit_id' => $ctxUnitId,
                'employee_id' => $ctxEmpId,
                'central_employee_id' => $ctx['central_employee_id'] ?? $centralId,
                'employee_email' => $ctx['email'] ?? $email,
                'category' => $category,
                'level' => $meta['level'] ?? null,
                'title' => $meta['title'],
                'document_number' => $meta['document_number'] ?? null,
                'document_date' => $meta['document_date'] ?? null,
                'notes' => $meta['notes'] ?? null,
                'file_path' => $rowFilePath,
                'original_filename' => $rowOrigName,
                'mime_type' => $rowMime,
                'file_size' => $rowSize,
                'uploaded_by' => $uploadedBy,
                'uploaded_at' => $fileMeta ? now() : ($doc?->uploaded_at ?? now()),
            ];

            if ($doc) {
                $doc->update($payload);
            } else {
                $doc = EmployeeDocument::create($payload);
            }

            // Mirror legacy CentralEmployeeDiploma row when non-linked central diploma changes
            if ($category === EmployeeDocument::CATEGORY_DIPLOMA && ! $ctxUnit->isExternal() && ! empty($ctx['central_employee_id'])) {
                CentralEmployeeDiploma::updateOrCreate(
                    ['central_employee_id' => (int) $ctx['central_employee_id'], 'level' => $meta['level']],
                    [
                        'institution_name' => $meta['title'] ?? null,
                        'graduation_year' => $meta['document_date'] ? substr((string) $meta['document_date'], 0, 4) : ($meta['graduation_year'] ?? null),
                        'diploma_number' => $meta['document_number'] ?? null,
                        'file_path' => $rowFilePath,
                        'original_filename' => $rowOrigName,
                        'file_size' => $rowSize,
                        'uploaded_at' => now(),
                    ]
                );
            }

            if ($ctxUnit->isExternal()) {
                $absPath = Storage::disk('public')->exists($rowFilePath) ? Storage::disk('public')->path($rowFilePath) : null;
                $this->pushUpsertToUnit($ctxUnit, $ctxEmpId, $doc, $meta, $fileMeta ? $absPath : null);
            }

            if (! $primaryDoc || $ctxUnitId === (int) $effectiveUnit->id) {
                $primaryDoc = $doc;
            }
        }

        $this->forgetCaches();

        return $primaryDoc ?? EmployeeDocument::where('sync_uuid', $syncUuid)->firstOrFail();
    }

    /**
     * Delete a document from HRD and propagate to linked unit(s) (or single unit for SK).
     */
    public function deleteFromHrd(EmployeeDocument $doc): void
    {
        $category = $doc->category;
        $syncUuid = $doc->sync_uuid;
        $level = $doc->level;

        if ($category === EmployeeDocument::CATEGORY_SK) {
            $targets = collect([$doc]);
        } else {
            $contexts = $this->resolveTargetContexts((int) $doc->school_unit_id, (int) $doc->employee_id, $doc->employee_email);
            $targets = EmployeeDocument::where('category', $category)
                ->where(function ($q) use ($syncUuid, $level, $contexts) {
                    if ($syncUuid) {
                        $q->where('sync_uuid', $syncUuid);
                    }
                    if ($category === EmployeeDocument::CATEGORY_DIPLOMA && $level && $contexts->isNotEmpty()) {
                        $q->orWhere(function ($sub) use ($level, $contexts) {
                            $sub->where('level', $level)->where(function ($pair) use ($contexts) {
                                foreach ($contexts as $c) {
                                    $pair->orWhere(fn ($p) => $p->where('school_unit_id', $c['unit_id'])->where('employee_id', $c['employee_id']));
                                }
                            });
                        });
                    }
                })
                ->get();
            if ($targets->isEmpty()) {
                $targets = collect([$doc]);
            }
        }

        $unitMap = SchoolUnit::where('is_active', true)->get()->keyBy('id');

        foreach ($targets as $item) {
            $unit = $unitMap->get($item->school_unit_id);
            if ($unit && $unit->isExternal()) {
                $this->pushDeleteToUnit($unit, (int) $item->employee_id, $item->category, $item->sync_uuid, $item->level);
            }
            if ($item->category === EmployeeDocument::CATEGORY_DIPLOMA && $item->central_employee_id && $item->level) {
                CentralEmployeeDiploma::where('central_employee_id', $item->central_employee_id)
                    ->where('level', $item->level)
                    ->delete();
            }
            if ($item->file_path && Storage::disk('public')->exists($item->file_path)) {
                Storage::disk('public')->delete($item->file_path);
            }
            $item->delete();
        }

        $this->forgetCaches();
    }

    /**
     * Handle incoming sync upload/update pushed by an external unit, mirror to siblings (excluding origin unit).
     */
    public function receiveFromUnit(
        SchoolUnit $originUnit,
        int $originEmployeeId,
        string $category,
        array $meta,
        ?UploadedFile $file = null
    ): EmployeeDocument {
        $syncUuid = $meta['sync_uuid'] ?: ('doc_' . Str::uuid());
        $fileMeta = null;
        if ($file) {
            $fileMeta = $this->optimizer->optimizeAndStoreDocument(
                $file,
                'employee-documents/' . $originUnit->id . '/' . $originEmployeeId . '/' . $category,
                $meta['title'] ?? ($meta['level'] ?? $category)
            );
        }

        $contexts = $this->resolveTargetContexts((int) $originUnit->id, $originEmployeeId, $meta['employee_email'] ?? null);
        $unitMap = SchoolUnit::where('is_active', true)->get()->keyBy('id');
        $originDoc = null;

        foreach ($contexts as $ctx) {
            $ctxUnitId = (int) $ctx['unit_id'];
            $ctxEmpId = (int) $ctx['employee_id'];
            $ctxUnit = $unitMap->get($ctxUnitId);
            if (! $ctxUnit) {
                continue;
            }

            $existingQuery = EmployeeDocument::where('school_unit_id', $ctxUnitId)
                ->where('employee_id', $ctxEmpId)
                ->where('category', $category);
            if ($category === EmployeeDocument::CATEGORY_DIPLOMA && ! empty($meta['level'])) {
                $doc = (clone $existingQuery)->where('level', $meta['level'])->first();
            } else {
                $doc = (clone $existingQuery)->where('sync_uuid', $syncUuid)->first();
            }

            $rowFilePath = $doc?->file_path;
            $rowOrigName = $doc?->original_filename;
            $rowMime = $doc?->mime_type ?? 'application/pdf';
            $rowSize = $doc?->file_size;

            if ($fileMeta) {
                if (! $originDoc) {
                    if ($rowFilePath && $rowFilePath !== $fileMeta['path'] && Storage::disk('public')->exists($rowFilePath)) {
                        Storage::disk('public')->delete($rowFilePath);
                    }
                    $rowFilePath = $fileMeta['path'];
                } else {
                    if ($rowFilePath && Storage::disk('public')->exists($rowFilePath)) {
                        Storage::disk('public')->delete($rowFilePath);
                    }
                    $ext = pathinfo($fileMeta['path'], PATHINFO_EXTENSION) ?: 'pdf';
                    $copyPath = 'employee-documents/' . $ctxUnitId . '/' . $ctxEmpId . '/' . $category . '/' . Str::uuid() . '.' . $ext;
                    Storage::disk('public')->copy($fileMeta['path'], $copyPath);
                    $rowFilePath = $copyPath;
                }
                $rowOrigName = $fileMeta['original_filename'];
                $rowMime = $fileMeta['mime_type'];
                $rowSize = $fileMeta['file_size'];
            }

            if (! $rowFilePath) {
                continue;
            }

            $centralId = CentralEmployee::where('linked_school_unit_id', $ctxUnitId)
                ->where('linked_employee_id', $ctxEmpId)
                ->value('id');

            $payload = [
                'sync_uuid' => $syncUuid,
                'school_unit_id' => $ctxUnitId,
                'employee_id' => $ctxEmpId,
                'central_employee_id' => $centralId,
                'employee_email' => $ctx['email'] ?? ($meta['employee_email'] ?? null),
                'category' => $category,
                'level' => $meta['level'] ?? null,
                'title' => $meta['title'],
                'document_number' => $meta['document_number'] ?? null,
                'document_date' => $meta['document_date'] ?? null,
                'notes' => $meta['notes'] ?? null,
                'file_path' => $rowFilePath,
                'original_filename' => $rowOrigName,
                'mime_type' => $rowMime,
                'file_size' => $rowSize,
                'uploaded_by' => 'unit',
                'uploaded_at' => $fileMeta ? now() : ($doc?->uploaded_at ?? now()),
            ];

            if ($doc) {
                $doc->update($payload);
            } else {
                $doc = EmployeeDocument::create($payload);
            }

            // Push ONLY to sibling external units (never back to originUnit!)
            if ($ctxUnit->isExternal() && $ctxUnitId !== (int) $originUnit->id) {
                $absPath = Storage::disk('public')->exists($rowFilePath) ? Storage::disk('public')->path($rowFilePath) : null;
                $this->pushUpsertToUnit($ctxUnit, $ctxEmpId, $doc, $meta, $fileMeta ? $absPath : null);
            }

            if ($ctxUnitId === (int) $originUnit->id) {
                $originDoc = $doc;
            }
        }

        $this->forgetCaches();

        return $originDoc ?? EmployeeDocument::where('sync_uuid', $syncUuid)->firstOrFail();
    }

    /**
     * Handle delete pushed from an external unit and mirror to siblings (excluding origin unit).
     */
    public function deleteFromUnit(
        SchoolUnit $originUnit,
        int $originEmployeeId,
        string $category,
        ?string $syncUuid = null,
        ?string $level = null
    ): void {
        $contexts = $this->resolveTargetContexts((int) $originUnit->id, $originEmployeeId);
        $targets = EmployeeDocument::where('category', $category)
            ->where(function ($q) use ($syncUuid, $level, $contexts, $category) {
                if ($syncUuid) {
                    $q->where('sync_uuid', $syncUuid);
                }
                if ($category === EmployeeDocument::CATEGORY_DIPLOMA && $level && $contexts->isNotEmpty()) {
                    $q->orWhere(function ($sub) use ($level, $contexts) {
                        $sub->where('level', $level)->where(function ($pair) use ($contexts) {
                            foreach ($contexts as $c) {
                                $pair->orWhere(fn ($p) => $p->where('school_unit_id', $c['unit_id'])->where('employee_id', $c['employee_id']));
                            }
                        });
                    });
                }
            })
            ->get();

        $unitMap = SchoolUnit::where('is_active', true)->get()->keyBy('id');

        foreach ($targets as $item) {
            $unit = $unitMap->get($item->school_unit_id);
            if ($unit && $unit->isExternal() && (int) $unit->id !== (int) $originUnit->id) {
                $this->pushDeleteToUnit($unit, (int) $item->employee_id, $category, $syncUuid ?: $item->sync_uuid, $level ?: $item->level);
            }
            if ($item->file_path && Storage::disk('public')->exists($item->file_path)) {
                Storage::disk('public')->delete($item->file_path);
            }
            $item->delete();
        }

        // Fallback: ensure siblings are notified even if HRD did not yet have a mirrored row
        if ($targets->isEmpty()) {
            foreach ($contexts as $ctx) {
                if ((int) $ctx['unit_id'] === (int) $originUnit->id) {
                    continue;
                }
                $sibUnit = $unitMap->get($ctx['unit_id']);
                if ($sibUnit && $sibUnit->isExternal()) {
                    $this->pushDeleteToUnit($sibUnit, (int) $ctx['employee_id'], $category, $syncUuid, $level);
                }
            }
        }

        $this->forgetCaches();
    }

    public function pushUpsertToUnit(SchoolUnit $unit, int $unitEmployeeId, EmployeeDocument $doc, array $meta = [], ?string $absoluteFilePath = null): bool
    {
        try {
            $fields = [
                'employee_id' => (string) $unitEmployeeId,
                'sync_uuid' => (string) $doc->sync_uuid,
                'category' => (string) $doc->category,
                'level' => (string) ($doc->level ?? ''),
                'title' => (string) $doc->title,
                'institution_name' => (string) ($meta['institution_name'] ?? $doc->title),
                'graduation_year' => (string) ($meta['graduation_year'] ?? ($doc->document_date ? $doc->document_date->format('Y') : '')),
                'diploma_number' => (string) ($meta['diploma_number'] ?? ($doc->document_number ?? '')),
                'document_number' => (string) ($doc->document_number ?? ''),
                'document_date' => $doc->document_date ? $doc->document_date->format('Y-m-d') : '',
                'notes' => (string) ($doc->notes ?? ''),
                'uploaded_by' => (string) ($doc->uploaded_by ?: 'hrd'),
            ];

            $pending = Http::timeout(15)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ]);

            if ($absoluteFilePath && is_file($absoluteFilePath)) {
                $stream = fopen($absoluteFilePath, 'r');
                $filename = $doc->original_filename ?: basename($absoluteFilePath);
                $response = $pending->attach('file', $stream, $filename)
                    ->post(rtrim($unit->api_url, '/') . '/documents/from-hrd', $fields);
            } else {
                $response = $pending->post(rtrim($unit->api_url, '/') . '/documents/from-hrd', $fields);
            }

            if ($response->successful()) {
                return true;
            }

            Log::warning("Gagal sync dokumen pegawai ke unit {$unit->name}: " . $response->body());
        } catch (\Throwable $e) {
            Log::error("Error pushUpsertToUnit ({$unit->name}): " . $e->getMessage());
        }

        return false;
    }

    public function pushDeleteToUnit(SchoolUnit $unit, int $unitEmployeeId, string $category, ?string $syncUuid = null, ?string $level = null): bool
    {
        try {
            $response = Http::timeout(10)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->post(rtrim($unit->api_url, '/') . '/documents/from-hrd/delete', [
                'employee_id' => $unitEmployeeId,
                'category' => $category,
                'sync_uuid' => $syncUuid,
                'level' => $level,
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::warning("Gagal hapus dokumen pegawai di unit {$unit->name}: " . $response->body());
        } catch (\Throwable $e) {
            Log::error("Error pushDeleteToUnit ({$unit->name}): " . $e->getMessage());
        }

        return false;
    }

    public function forgetCaches(): void
    {
        Cache::forget('hrd_employees_all');
        Cache::forget('sd_employees_all');
    }
}
