<?php

namespace App\Http\Controllers;

use App\Models\Payslip;
use App\Models\SchoolUnit;
use App\Models\Setting;
use App\Services\SchoolUnitService;
use App\Support\AttendanceEmployeeHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class PayslipController extends Controller
{
    protected $schoolUnitService;

    public function __construct(SchoolUnitService $schoolUnitService)
    {
        $this->schoolUnitService = $schoolUnitService;
    }

    public function index(Request $request)
    {
        $cutoffDate = (int) Setting::get('payroll_cutoff_date', 25);
        $today = Carbon::now();
        $latestPeriod = $today->day > $cutoffDate
            ? $today->format('Y-m')
            : $today->copy()->subMonth()->format('Y-m');

        $lastMonth = Carbon::now()->subMonth()->format('Y-m');
        $currentMonth = Carbon::now()->format('Y-m');
        $month = $request->query('month', $latestPeriod);
        $unitId = $request->query('unit_id');
        $position = $request->query('position');
        $search = $request->query('search');

        // Fetch all active employees from units for payslips
        $allEmployees = $this->schoolUnitService->getAllEmployees(true);
        $mutatedOutCutoffs = AttendanceEmployeeHelper::resolveMutationOutCutoffs();

        $employeesCollection = collect($allEmployees)->filter(function ($emp) use ($mutatedOutCutoffs, $month) {
            if (str_starts_with(trim((string) ($emp['notes'] ?? '')), '[Mutasi] Dipindahkan')) {
                return false;
            }
            $uId = (int) ($emp['unit_id'] ?? 0);
            $eId = (int) ($emp['id'] ?? 0);
            $key = $uId . '_' . $eId;
            if ($uId && $eId && isset($mutatedOutCutoffs[$key])) {
                $mutMonth = substr((string) $mutatedOutCutoffs[$key], 0, 7);
                if ($month >= $mutMonth) {
                    return false;
                }
            }
            return true;
        });

        if ($unitId) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($unitId) {
                return ($emp['unit_id'] ?? '') == $unitId;
            });
        }

        $employeesCollection = AttendanceEmployeeHelper::prepareCollection($employeesCollection, $unitId);

        // Extract unique positions (jabatan) - adapts to selected unit!
        $positions = $employeesCollection
            ->map(function ($emp) {
                return $emp['position'] ?? $emp['subject_position'] ?? null;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();

        if ($position) {
            if (!$positions->contains($position)) {
                $position = null;
            } else {
                $employeesCollection = $employeesCollection->filter(function ($emp) use ($position) {
                    return ($emp['position'] ?? $emp['subject_position'] ?? '') === $position;
                });
            }
        }

        if (!empty($search)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($search) {
                return str_contains(strtolower($emp['name'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['nuptk_nip_nik'] ?? ''), strtolower($search));
            });
        }

        // Fetch uploaded payslips for the given month
        $payslips = Payslip::where('period', $month)->get()->keyBy(function($item) {
            return $item->school_unit_id . '-' . $item->employee_id;
        });

        // Combine
        $employeesList = $employeesCollection->map(function ($emp) use ($payslips) {
            $key = $emp['unit_id'] . '-' . $emp['id'];
            $payslip = $payslips->get($key);
            if (! $payslip && ! empty($emp['pimpinan_unit_id']) && ! empty($emp['pimpinan_employee_id'])) {
                $payslip = $payslips->get($emp['pimpinan_unit_id'] . '-' . $emp['pimpinan_employee_id']);
            }
            $emp['payslip'] = $payslip;
            return $emp;
        })->sortBy('name')->values()->toArray();

        // Paginate
        $total = count($employeesList);
        $perPageReq = $request->query('per_page', 50);
        $perPage = $perPageReq === 'all' ? ($total > 0 ? $total : 1) : (int) $perPageReq;
        
        $page = $request->query('page', 1);
        $paginatedEmployees = new \Illuminate\Pagination\LengthAwarePaginator(
            array_slice($employeesList, ($page - 1) * $perPage, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $units = SchoolUnit::where('is_active', true)->get();

        $globalNote = Setting::get('payslip_global_note', '');
        $periodNote = Setting::get("payslip_note_{$month}", '');

        return mobile_view('payslips.index', compact('paginatedEmployees', 'units', 'month', 'unitId', 'positions', 'position', 'lastMonth', 'currentMonth', 'latestPeriod', 'cutoffDate', 'globalNote', 'periodNote'));
    }

    public function store(Request $request)
    {
        $exists = Payslip::where([
            'employee_id' => $request->employee_id,
            'school_unit_id' => $request->school_unit_id,
            'period' => $request->period
        ])->exists();

        $request->validate([
            'employee_id' => 'required|integer',
            'school_unit_id' => 'required|integer',
            'period' => 'required|string|size:7', // YYYY-MM
            'payslip_file' => ($exists ? 'nullable' : 'required') . '|file|mimes:pdf|extensions:pdf|max:5120', // 5MB max
            'attachment_file' => 'nullable|file|mimes:pdf,png,jpg,jpeg|extensions:pdf,png,jpg,jpeg|max:5120', // 5MB max
        ]);

        try {
            // Find existing payslip to replace or create new
            $payslip = Payslip::firstOrNew([
                'employee_id' => $request->employee_id,
                'school_unit_id' => $request->school_unit_id,
                'period' => $request->period
            ]);

            if ($request->hasFile('payslip_file')) {
                $file = $request->file('payslip_file');
                
                // Generate a safe filename
                $filename = 'payslip_' . $request->school_unit_id . '_' . $request->employee_id . '_' . $request->period . '_' . time() . '.pdf';
                
                // Store in storage/app/public/payslips
                $path = $file->storeAs('payslips/' . $request->period, $filename, 'public');

                // Delete old file if exists
                if ($payslip->exists && $payslip->file_path && Storage::disk('public')->exists($payslip->file_path)) {
                    Storage::disk('public')->delete($payslip->file_path);
                }

                $payslip->file_path = $path;
                $payslip->original_filename = $file->getClientOriginalName();
            }

            // Handle optional attachment file
            if ($request->hasFile('attachment_file')) {
                // Delete old attachment file if exists
                if ($payslip->exists && $payslip->attachment_path && Storage::disk('public')->exists($payslip->attachment_path)) {
                    Storage::disk('public')->delete($payslip->attachment_path);
                }

                $attachmentFile = $request->file('attachment_file');
                $ext = strtolower((string) ($attachmentFile->extension() ?: $attachmentFile->getClientOriginalExtension()));
                if (! in_array($ext, ['pdf', 'png', 'jpg', 'jpeg'], true)) {
                    $ext = 'pdf';
                }
                
                if (in_array($ext, ['png', 'jpg', 'jpeg'])) {
                    // Compress Image using Intervention Image (v4)
                    $attachmentFilename = 'payslip_attachment_' . $request->school_unit_id . '_' . $request->employee_id . '_' . $request->period . '_' . time() . '.jpg';
                    $attachmentPath = 'payslips/' . $request->period . '/' . $attachmentFilename;

                    $manager = new ImageManager(new Driver());
                    $img = $manager->decode($attachmentFile->getPathname());
                    
                    // Resize/scale to maximum width of 1200px (preserving aspect ratio)
                    $img->scale(width: 1200);
                    
                    // Encode to JPEG at 70% quality
                    $encoded = $img->encode(new \Intervention\Image\Encoders\JpegEncoder(70));
                    
                    Storage::disk('public')->put($attachmentPath, (string) $encoded);
                } else {
                    // PDF attachment - store as is
                    $attachmentFilename = 'payslip_attachment_' . $request->school_unit_id . '_' . $request->employee_id . '_' . $request->period . '_' . time() . '.' . $ext;
                    $attachmentPath = $attachmentFile->storeAs('payslips/' . $request->period, $attachmentFilename, 'public');
                }

                $payslip->attachment_path = $attachmentPath;
                $payslip->original_attachment_name = $attachmentFile->getClientOriginalName();
            }

            $payslip->save();

            // Notify the unit application about the new payslip
            $this->notifyUnitAboutPayslip($payslip);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Berkas berhasil diunggah.',
                    'payslip' => [
                        'id' => $payslip->id,
                        'file_url' => $payslip->file_path ? Storage::url($payslip->file_path) : null,
                        'original_filename' => $payslip->original_filename ?? ($payslip->file_path ? basename($payslip->file_path) : null),
                        'attachment_url' => $payslip->attachment_path ? Storage::url($payslip->attachment_path) : null,
                        'original_attachment_name' => $payslip->original_attachment_name ?? ($payslip->attachment_path ? basename($payslip->attachment_path) : null),
                    ]
                ]);
            }

            if ($request->filled('redirect_url')) {
                return redirect($request->input('redirect_url'))->with('success', 'Slip gaji berhasil diunggah.');
            }

            return back()->with('success', 'Slip gaji berhasil diunggah.');
        } catch (\Exception $e) {
            Log::error('Upload Payslip Error: ' . $e->getMessage());
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengunggah slip gaji: ' . $e->getMessage()
                ], 422);
            }
            return back()->with('error', 'Gagal mengunggah slip gaji: ' . $e->getMessage());
        }
    }

    /**
     * Update payslip notes (global SOP note and period-specific note).
     */
    public function updateNotes(Request $request)
    {
        $request->validate([
            'period' => 'required|string|size:7',
            'global_note' => 'nullable|string',
            'period_note' => 'nullable|string',
        ]);

        $period = $request->input('period');
        $globalNote = $request->input('global_note');
        $periodNote = $request->input('period_note');

        Setting::set('payslip_global_note', $globalNote);
        Setting::set("payslip_note_{$period}", $periodNote);

        // Notify active units about notes update
        $units = SchoolUnit::where('is_active', true)->external()->get();
        foreach ($units as $unit) {
            try {
                Http::timeout(3)->withHeaders([
                    'X-API-TOKEN' => $unit->api_token,
                    'Accept' => 'application/json',
                ])->post(rtrim($unit->api_url, '/') . '/sync/payslip-notes', [
                    'period' => $period,
                    'global_note' => $globalNote,
                    'period_note' => $periodNote,
                ]);
            } catch (\Exception $e) {
                Log::warning("Failed to sync payslip notes to unit {$unit->name}: " . $e->getMessage());
            }
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Catatan slip gaji berhasil disimpan dan disinkronkan.',
                'global_note' => $globalNote,
                'period_note' => $periodNote,
            ]);
        }

        return back()->with('success', 'Catatan slip gaji berhasil disimpan.');
    }

    /**
     * Send payslip notification to the unit application.
     */
    private function notifyUnitAboutPayslip(Payslip $payslip)
    {
        $unit = SchoolUnit::find($payslip->school_unit_id);
        if (!$unit || !$unit->isExternal()) return;

        $fileUrl = $payslip->file_path ? asset('storage/' . $payslip->file_path) : null;
        $attachmentUrl = $payslip->attachment_path ? asset('storage/' . $payslip->attachment_path) : null;

        $globalNote = Setting::get('payslip_global_note', '');
        $periodNote = Setting::get("payslip_note_{$payslip->period}", '');

        try {
            Http::timeout(3)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->post(rtrim($unit->api_url, '/') . '/sync/payslips', [
                'employee_id' => $payslip->employee_id,
                'period' => $payslip->period,
                'file_url' => $fileUrl,
                'attachment_url' => $attachmentUrl,
                'global_note' => $globalNote,
                'period_note' => $periodNote,
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send payslip notification to unit {$unit->name}: " . $e->getMessage());
        }
    }

    public function destroy(Payslip $payslip)
    {
        try {
            if ($payslip->file_path && Storage::disk('public')->exists($payslip->file_path)) {
                Storage::disk('public')->delete($payslip->file_path);
            }
            if ($payslip->attachment_path && Storage::disk('public')->exists($payslip->attachment_path)) {
                Storage::disk('public')->delete($payslip->attachment_path);
            }
            $payslip->delete();
            
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Slip gaji berhasil dihapus.'
                ]);
            }

            if (request()->filled('redirect_url')) {
                return redirect(request()->input('redirect_url'))->with('success', 'Slip gaji berhasil dihapus.');
            }

            return back()->with('success', 'Slip gaji berhasil dihapus.');
        } catch (\Exception $e) {
            Log::error('Delete Payslip Error: ' . $e->getMessage());
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus slip gaji: ' . $e->getMessage()
                ], 422);
            }
            return back()->with('error', 'Gagal menghapus slip gaji: ' . $e->getMessage());
        }
    }

    /**
     * Delete only the attachment from a payslip.
     */
    public function destroyAttachment(Payslip $payslip)
    {
        try {
            if ($payslip->attachment_path && Storage::disk('public')->exists($payslip->attachment_path)) {
                Storage::disk('public')->delete($payslip->attachment_path);
            }
            $payslip->attachment_path = null;
            $payslip->original_attachment_name = null;
            $payslip->save();

            $this->notifyUnitAboutPayslip($payslip);

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Lampiran berhasil dihapus.',
                    'payslip' => [
                        'id' => $payslip->id,
                        'file_url' => $payslip->file_path ? Storage::url($payslip->file_path) : null,
                        'original_filename' => $payslip->original_filename ?? ($payslip->file_path ? basename($payslip->file_path) : null),
                        'attachment_url' => null,
                        'original_attachment_name' => null,
                    ]
                ]);
            }

            return back()->with('success', 'Lampiran berhasil dihapus.');
        } catch (\Exception $e) {
            Log::error('Delete Attachment Error: ' . $e->getMessage());
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus lampiran: ' . $e->getMessage()
                ], 422);
            }
            return back()->with('error', 'Gagal menghapus lampiran: ' . $e->getMessage());
        }
    }

    /**
     * Trigger manual synchronization of payslips for a given month.
     */
    public function triggerSync(Request $request)
    {
        $month = $request->query('month', date('Y-m'));
        $payslips = Payslip::where('period', $month)->get();

        $globalNote = Setting::get('payslip_global_note', '');
        $periodNote = Setting::get("payslip_note_{$month}", '');

        // Sync notes to all units
        $units = SchoolUnit::where('is_active', true)->external()->get();
        foreach ($units as $unit) {
            try {
                Http::timeout(3)->withHeaders([
                    'X-API-TOKEN' => $unit->api_token,
                    'Accept' => 'application/json',
                ])->post(rtrim($unit->api_url, '/') . '/sync/payslip-notes', [
                    'period' => $month,
                    'global_note' => $globalNote,
                    'period_note' => $periodNote,
                ]);
            } catch (\Exception $e) {
                // Ignore
            }
        }
        
        foreach ($payslips as $payslip) {
            $this->notifyUnitAboutPayslip($payslip);
        }
        
        return redirect()->back()->with('success', 'Sinkronisasi slip gaji dan catatan periode ' . $month . ' ke unit sekolah berhasil dipicu.');
    }
}
