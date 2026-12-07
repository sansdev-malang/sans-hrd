<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use App\Models\SchoolUnit;
use App\Services\EmployeeDocumentSyncService;
use App\Services\FileOptimizerService;
use Illuminate\Http\Request;

class DocumentSyncApiController extends Controller
{
    public function __construct(
        protected EmployeeDocumentSyncService $docSync
    ) {}

    /**
     * Receive document upload/update pushed by a school unit (Ijazah or Lainnya only; SK is HRD-only).
     */
    public function storeOrUpdate(Request $request)
    {
        $validated = $request->validate([
            'school_unit_id' => 'required|integer|exists:school_units,id',
            'employee_id' => 'required|integer',
            'employee_email' => 'nullable|email|max:255',
            'sync_uuid' => 'nullable|string|max:64',
            'category' => 'required|in:diploma,sk,other',
            'level' => 'nullable|string|max:20',
            'title' => 'required|string|max:255',
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|string|max:20',
            'diploma_number' => 'nullable|string|max:120',
            'document_number' => 'nullable|string|max:120',
            'document_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'file' => $request->input('category') === 'other'
                ? FileOptimizerService::otherDocumentFileRules(false)
                : 'nullable|file|mimes:pdf|mimetypes:application/pdf|extensions:pdf|max:10240',
        ]);

        if ($validated['category'] === EmployeeDocument::CATEGORY_SK) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen SK hanya dapat diunggah melalui HRD Pusat.',
            ], 403);
        }

        if ($request->hasFile('file')) {
            $ext = strtolower($request->file('file')->getClientOriginalExtension());
            $mime = strtolower((string) $request->file('file')->getMimeType());
            if ($validated['category'] === EmployeeDocument::CATEGORY_DIPLOMA && $ext !== 'pdf' && $mime !== 'application/pdf') {
                return response()->json(['success' => false, 'message' => 'File Ijazah wajib berformat PDF.'], 422);
            }
        }

        $unit = SchoolUnit::findOrFail($validated['school_unit_id']);
        $doc = $this->docSync->receiveFromUnit(
            $unit,
            (int) $validated['employee_id'],
            $validated['category'],
            $validated,
            $request->file('file')
        );

        return response()->json([
            'success' => true,
            'sync_uuid' => $doc->sync_uuid,
            'document_id' => $doc->id,
        ]);
    }

    /**
     * Receive document deletion pushed by a school unit.
     */
    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'school_unit_id' => 'required|integer|exists:school_units,id',
            'employee_id' => 'required|integer',
            'category' => 'required|in:diploma,sk,other',
            'sync_uuid' => 'nullable|string|max:64',
            'level' => 'nullable|string|max:20',
        ]);

        if ($validated['category'] === EmployeeDocument::CATEGORY_SK) {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen SK hanya dapat dikelola melalui HRD Pusat.',
            ], 403);
        }

        $unit = SchoolUnit::findOrFail($validated['school_unit_id']);
        $this->docSync->deleteFromUnit(
            $unit,
            (int) $validated['employee_id'],
            $validated['category'],
            $validated['sync_uuid'] ?? null,
            $validated['level'] ?? null
        );

        return response()->json(['success' => true]);
    }
}
