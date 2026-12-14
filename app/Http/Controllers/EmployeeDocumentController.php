<?php

namespace App\Http\Controllers;

use App\Models\CentralEmployee;
use App\Models\CentralEmployeeDiploma;
use App\Models\EmployeeDocument;
use App\Models\EmployeeMutation;
use App\Models\SchoolUnit;
use App\Services\EmployeeDocumentSyncService;
use App\Services\FileOptimizerService;
use App\Services\SchoolUnitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeDocumentController extends Controller
{
    public function __construct(
        protected SchoolUnitService $unitService,
        protected EmployeeDocumentSyncService $docSync
    ) {}

    public function index(Request $request)
    {
        $activeTab = in_array($request->query('tab'), ['diploma', 'sk', 'other'], true)
            ? $request->query('tab')
            : 'diploma';

        $schoolUnits = SchoolUnit::where('is_active', true)->orderBy('name')->get();
        $rawEmployees = $this->excludeMutatedOut($this->unitService->getAllEmployees());
        $collection = collect($rawEmployees)
            ->reject(fn ($emp) => $this->isTukangPosition((array) $emp));

        if ($request->filled('unit')) {
            $unitId = (string) $request->query('unit');
            $collection = $collection->filter(fn ($emp) => (string) ($emp['unit_id'] ?? '') === $unitId);
        } else {
            // Skip duplicate linked rows in Yayasan when showing all units; keep each canonical unit row
            $collection = $collection->filter(fn ($emp) => empty($emp['is_linked_unit_employee']));
        }

        if ($request->filled('search')) {
            $search = strtolower(trim((string) $request->query('search')));
            $collection = $collection->filter(function ($emp) use ($search) {
                return str_contains(strtolower((string) ($emp['name'] ?? '')), $search)
                    || str_contains(strtolower((string) ($emp['niy'] ?? '')), $search)
                    || str_contains(strtolower((string) ($emp['position'] ?? '')), $search);
            });
        }

        $hrdDocs = EmployeeDocument::all();
        $centralDiplomas = CentralEmployeeDiploma::all()->groupBy('central_employee_id');
        $levels = CentralEmployeeDiploma::LEVELS;

        $employees = $collection->sortBy('name')->values()->map(function ($emp) use ($hrdDocs, $centralDiplomas) {
            $isLinkedCentral = ! empty($emp['is_linked_unit_employee']) && ! empty($emp['linked_school_unit_id']);
            $effUnitId = (int) ($isLinkedCentral ? $emp['linked_school_unit_id'] : ($emp['unit_id'] ?? 0));
            $effEmpId = (int) ($isLinkedCentral ? $emp['linked_employee_id'] : ($emp['id'] ?? 0));
            $emailKey = ! empty($emp['email']) ? strtolower(trim((string) $emp['email'])) : null;

            // Match HRD local EmployeeDocument rows
            $empHrdDocs = $hrdDocs->filter(function ($d) use ($effUnitId, $effEmpId, $emailKey) {
                if ((int) $d->school_unit_id === $effUnitId && (int) $d->employee_id === $effEmpId) {
                    return true;
                }
                if ($d->category !== EmployeeDocument::CATEGORY_SK && $emailKey && strtolower((string) $d->employee_email) === $emailKey) {
                    return true;
                }
                return false;
            });

            // 1) Merge Diplomas (HRD EmployeeDocument -> CentralEmployeeDiploma -> Remote Unit diplomas)
            $diplomaMap = [];
            foreach (($emp['diplomas'] ?? []) as $rd) {
                $lvl = strtolower((string) ($rd['level'] ?? ''));
                if ($lvl) {
                    $diplomaMap[$lvl] = [
                        'source' => ! empty($emp['is_central']) && ! $isLinkedCentral ? 'central_diploma' : 'unit_diploma',
                        'id' => (int) $rd['id'],
                        'unit_id' => $effUnitId,
                        'level' => $lvl,
                        'institution_name' => $rd['institution_name'] ?? null,
                        'graduation_year' => $rd['graduation_year'] ?? null,
                        'diploma_number' => $rd['diploma_number'] ?? null,
                        'original_filename' => $rd['original_filename'] ?? null,
                        'file_size' => $rd['file_size'] ?? null,
                    ];
                }
            }
            if (! empty($emp['is_central']) && ! $isLinkedCentral) {
                foreach ($centralDiplomas->get($effEmpId, collect()) as $cd) {
                    $diplomaMap[$cd->level] = [
                        'source' => 'central_diploma',
                        'id' => $cd->id,
                        'unit_id' => $effUnitId,
                        'level' => $cd->level,
                        'institution_name' => $cd->institution_name,
                        'graduation_year' => $cd->graduation_year,
                        'diploma_number' => $cd->diploma_number,
                        'original_filename' => $cd->original_filename,
                        'file_size' => $cd->file_size,
                    ];
                }
            }
            foreach ($empHrdDocs->where('category', EmployeeDocument::CATEGORY_DIPLOMA) as $hd) {
                $lvl = strtolower((string) $hd->level);
                if (! $lvl) {
                    continue;
                }
                $diplomaMap[$lvl] = [
                    'source' => 'hrd_doc',
                    'id' => $hd->id,
                    'unit_id' => $hd->school_unit_id,
                    'level' => $lvl,
                    'institution_name' => $hd->title,
                    'graduation_year' => $hd->document_date ? $hd->document_date->format('Y') : null,
                    'diploma_number' => $hd->document_number,
                    'original_filename' => $hd->original_filename,
                    'file_size' => $hd->file_size,
                ];
            }

            // 2) Merge SK (strictly per effective unit & employee)
            $skMap = [];
            foreach ($empHrdDocs->where('category', EmployeeDocument::CATEGORY_SK)->where('school_unit_id', $effUnitId)->where('employee_id', $effEmpId) as $hd) {
                $key = $hd->sync_uuid ?: ('hrd-' . $hd->id);
                $skMap[$key] = [
                    'source' => 'hrd_doc',
                    'id' => $hd->id,
                    'sync_uuid' => $hd->sync_uuid,
                    'unit_id' => $hd->school_unit_id,
                    'title' => $hd->title,
                    'document_number' => $hd->document_number,
                    'document_date' => $hd->document_date?->format('Y-m-d'),
                    'notes' => $hd->notes,
                    'original_filename' => $hd->original_filename,
                    'mime_type' => $hd->mime_type,
                    'file_size' => $hd->file_size,
                ];
            }
            foreach (collect($emp['employee_documents'] ?? [])->where('category', EmployeeDocument::CATEGORY_SK) as $ud) {
                $key = $ud['sync_uuid'] ?? ('unit-' . $ud['id']);
                if (! isset($skMap[$key])) {
                    $skMap[$key] = [
                        'source' => 'unit_doc',
                        'id' => $ud['id'],
                        'sync_uuid' => $ud['sync_uuid'] ?? null,
                        'unit_id' => $effUnitId,
                        'title' => $ud['title'],
                        'document_number' => $ud['document_number'] ?? null,
                        'document_date' => $ud['document_date'] ?? null,
                        'notes' => $ud['notes'] ?? null,
                        'original_filename' => $ud['original_filename'] ?? null,
                        'mime_type' => $ud['mime_type'] ?? 'application/pdf',
                        'file_size' => $ud['file_size'] ?? null,
                    ];
                }
            }

            // 3) Merge Lainnya (shared across linked units)
            $otherMap = [];
            foreach ($empHrdDocs->where('category', EmployeeDocument::CATEGORY_OTHER) as $hd) {
                $key = $hd->sync_uuid ?: ('hrd-' . $hd->id);
                $otherMap[$key] = [
                    'source' => 'hrd_doc',
                    'id' => $hd->id,
                    'sync_uuid' => $hd->sync_uuid,
                    'unit_id' => $hd->school_unit_id,
                    'title' => $hd->title,
                    'notes' => $hd->notes,
                    'original_filename' => $hd->original_filename,
                    'mime_type' => $hd->mime_type,
                    'file_size' => $hd->file_size,
                ];
            }
            foreach (collect($emp['employee_documents'] ?? [])->where('category', EmployeeDocument::CATEGORY_OTHER) as $ud) {
                $key = $ud['sync_uuid'] ?? ('unit-' . $ud['id']);
                if (! isset($otherMap[$key])) {
                    $otherMap[$key] = [
                        'source' => 'unit_doc',
                        'id' => $ud['id'],
                        'sync_uuid' => $ud['sync_uuid'] ?? null,
                        'unit_id' => $effUnitId,
                        'title' => $ud['title'],
                        'notes' => $ud['notes'] ?? null,
                        'original_filename' => $ud['original_filename'] ?? null,
                        'mime_type' => $ud['mime_type'] ?? 'application/pdf',
                        'file_size' => $ud['file_size'] ?? null,
                    ];
                }
            }

            $emp['effective_unit_id'] = $effUnitId;
            $emp['effective_employee_id'] = $effEmpId;
            $emp['merged_diplomas'] = $diplomaMap;
            $emp['merged_sk'] = array_values($skMap);
            $emp['merged_other'] = array_values($otherMap);

            return $emp;
        });

        return mobile_view('employees.documents', [
            'employees' => $employees,
            'schoolUnits' => $schoolUnits,
            'levels' => $levels,
            'activeTab' => $activeTab,
        ]);
    }

    public function store(Request $request)
    {
        $category = $request->input('category');
        $rules = [
            'school_unit_id' => 'required|integer|exists:school_units,id',
            'employee_id' => 'required|integer',
            'employee_email' => 'nullable|email|max:255',
            'category' => 'required|in:diploma,sk,other',
            'level' => $category === 'diploma'
                ? ['required', Rule::in(array_keys(CentralEmployeeDiploma::LEVELS))]
                : 'nullable|string',
            'title' => $category === 'diploma' ? 'nullable|string|max:255' : 'required|string|max:255',
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|string|max:10',
            'diploma_number' => 'nullable|string|max:120',
            'document_number' => 'nullable|string|max:120',
            'document_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'file' => $category === 'other'
                ? FileOptimizerService::otherDocumentFileRules(true)
                : 'required|file|mimes:pdf|mimetypes:application/pdf|max:10240',
        ];

        $messages = [
            'title.required' => 'Judul dokumen wajib diisi.',
            'file.required' => 'Berkas dokumen wajib diunggah.',
            'file.mimes' => $category === 'other'
                ? 'Format berkas harus PDF atau Gambar (JPG/PNG/WebP).'
                : 'Berkas Ijazah dan SK wajib berformat PDF (.pdf).',
            'file.mimetypes' => 'Berkas Ijazah dan SK wajib berformat PDF.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ];

        $validated = $request->validate($rules, $messages);
        $unit = SchoolUnit::findOrFail($validated['school_unit_id']);

        $meta = [
            'employee_email' => $validated['employee_email'] ?? null,
            'level' => $validated['level'] ?? null,
            'title' => $category === 'diploma'
                ? (($validated['institution_name'] ?? null) ?: (($validated['title'] ?? null) ?: (CentralEmployeeDiploma::LEVELS[$validated['level']] ?? strtoupper((string) $validated['level']))))
                : ($validated['title'] ?? ''),
            'institution_name' => $validated['institution_name'] ?? null,
            'graduation_year' => $validated['graduation_year'] ?? null,
            'diploma_number' => $validated['diploma_number'] ?? ($validated['document_number'] ?? null),
            'document_number' => $validated['document_number'] ?? ($validated['diploma_number'] ?? null),
            'document_date' => $validated['document_date'] ?? (! empty($validated['graduation_year']) && preg_match('/^\d{4}$/', (string) $validated['graduation_year']) ? $validated['graduation_year'] . '-01-01' : null),
            'notes' => $validated['notes'] ?? null,
        ];

        $doc = $this->docSync->storeFromHrd(
            $unit,
            (int) $validated['employee_id'],
            $category,
            $meta,
            $request->file('file'),
            null,
            'hrd'
        );

        $label = match ($category) {
            'sk' => 'SK Pegawai (' . $doc->title . ')',
            'other' => 'Dokumen "' . $doc->title . '"',
            default => 'Ijazah PDF ' . strtoupper((string) $doc->level),
        };

        return redirect()->route('employees.documents.index', array_filter([
            'tab' => $category,
            'unit' => $request->input('filter_unit'),
            'search' => $request->input('filter_search'),
        ]))->with('success', "{$label} berhasil disimpan dan disinkronkan ke unit.");
    }

    public function update(Request $request, EmployeeDocument $document)
    {
        $category = $document->category;
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'document_number' => 'nullable|string|max:120',
            'document_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'file' => $category === 'other'
                ? FileOptimizerService::otherDocumentFileRules(false)
                : 'nullable|file|mimes:pdf|mimetypes:application/pdf|max:10240',
        ]);

        $unit = SchoolUnit::findOrFail($document->school_unit_id);
        $this->docSync->storeFromHrd(
            $unit,
            (int) $document->employee_id,
            $category,
            [
                'employee_email' => $document->employee_email,
                'level' => $document->level,
                'title' => $validated['title'],
                'document_number' => $validated['document_number'] ?? null,
                'document_date' => $validated['document_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ],
            $request->file('file'),
            $document,
            'hrd'
        );

        return redirect()->route('employees.documents.index', array_filter([
            'tab' => $category,
            'unit' => $request->input('filter_unit'),
            'search' => $request->input('filter_search'),
        ]))->with('success', "Dokumen \"{$validated['title']}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, $id)
    {
        $source = $request->input('source', 'hrd_doc');

        if ($source === 'central_diploma') {
            $diploma = CentralEmployeeDiploma::with('centralEmployee')->findOrFail($id);
            if ($diploma->file_path && Storage::disk('public')->exists($diploma->file_path)) {
                Storage::disk('public')->delete($diploma->file_path);
            }
            EmployeeDocument::where('central_employee_id', $diploma->central_employee_id)
                ->where('category', EmployeeDocument::CATEGORY_DIPLOMA)
                ->where('level', $diploma->level)
                ->delete();
            $diploma->delete();
            $this->docSync->forgetCaches();

            return redirect()->back()->with('success', 'Berkas ijazah PDF berhasil dihapus.');
        }

        if ($source === 'unit_diploma') {
            $unitId = (int) $request->input('unit_id');
            $empId = (int) $request->input('employee_id');
            $level = (string) $request->input('level');
            $contexts = $this->docSync->resolveTargetContexts($unitId, $empId);
            foreach ($contexts as $ctx) {
                $u = SchoolUnit::find($ctx['unit_id']);
                if ($u && $u->isExternal()) {
                    $this->docSync->pushDeleteToUnit($u, (int) $ctx['employee_id'], EmployeeDocument::CATEGORY_DIPLOMA, null, $level);
                }
            }
            $this->docSync->forgetCaches();

            return redirect()->back()->with('success', 'Berkas ijazah unit berhasil dihapus dan disinkronkan.');
        }

        if ($source === 'unit_doc') {
            $unit = SchoolUnit::findOrFail((int) $request->input('unit_id'));
            $empId = (int) $request->input('employee_id');
            $syncUuid = (string) $request->input('sync_uuid');
            $cat = (string) $request->input('category', 'other');
            if ($cat === 'sk') {
                $this->docSync->pushDeleteToUnit($unit, $empId, 'sk', $syncUuid, null);
            } else {
                foreach ($this->docSync->resolveTargetContexts($unit->id, $empId) as $ctx) {
                    $u = SchoolUnit::find($ctx['unit_id']);
                    if ($u && $u->isExternal()) {
                        $this->docSync->pushDeleteToUnit($u, (int) $ctx['employee_id'], $cat, $syncUuid, null);
                    }
                }
            }
            $this->docSync->forgetCaches();

            return redirect()->back()->with('success', 'Dokumen unit berhasil dihapus.');
        }

        $doc = EmployeeDocument::findOrFail($id);
        $this->docSync->deleteFromHrd($doc);

        return redirect()->back()->with('success', 'Dokumen berhasil dihapus dari HRD dan unit terkait.');
    }

    public function download(Request $request, $source, $unitId, $docId)
    {
        $inline = $request->boolean('preview');

        if ($source === 'hrd_doc') {
            $doc = EmployeeDocument::findOrFail($docId);
            if (! $doc->file_path || ! Storage::disk('public')->exists($doc->file_path)) {
                abort(404, 'File dokumen tidak ditemukan di server HRD.');
            }
            $filename = $doc->original_filename ?: basename($doc->file_path);
            if ($inline) {
                return response()->file(Storage::disk('public')->path($doc->file_path), [
                    'Content-Type' => $doc->mime_type ?: 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
                ]);
            }
            return Storage::disk('public')->download($doc->file_path, $filename);
        }

        if ($source === 'central_diploma') {
            return app(EmployeeController::class)->downloadDiploma($request, $unitId, $docId);
        }

        $unit = SchoolUnit::findOrFail($unitId);
        $endpoint = $source === 'unit_diploma'
            ? "/diplomas/{$docId}/download"
            : "/documents/{$docId}/download";

        $response = Http::timeout(15)->withHeaders([
            'X-API-TOKEN' => $unit->api_token,
        ])->get(rtrim($unit->api_url, '/') . $endpoint);

        if (! $response->successful()) {
            abort($response->status(), 'Gagal mengambil dokumen dari unit sekolah.');
        }

        $contentType = $response->header('Content-Type') ?: 'application/pdf';
        $disposition = $inline ? 'inline' : 'attachment';
        $ext = str_contains($contentType, 'webp') ? 'webp' : (str_contains($contentType, 'png') ? 'png' : (str_contains($contentType, 'jpeg') ? 'jpg' : 'pdf'));
        $filename = Str::slug($source . '_' . $docId, '_') . '.' . $ext;

        return response($response->body(), 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
        ]);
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

    protected function isTukangPosition(array $emp): bool
    {
        $position = trim((string) ($emp['position'] ?? ''));
        $typeName = trim((string) ($emp['employee_type']['name'] ?? ($emp['employee_type_name'] ?? '')));

        return preg_match('/\btukang\b/i', $position) === 1
            || preg_match('/\btukang\b/i', $typeName) === 1;
    }
}
