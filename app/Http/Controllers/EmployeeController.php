<?php

namespace App\Http\Controllers;

use App\Models\AdmsCommand;
use App\Models\BonusSchema;
use App\Models\CentralEmployee;
use App\Models\CentralEmployeeDiploma;
use App\Models\EmployeeAttendanceSetting;
use App\Models\EmployeeDeviceMapping;
use App\Models\EmployeeMutation;
use App\Models\EmployeeWorkingShift;
use App\Models\SchoolUnit;
use App\Models\User;
use App\Models\WorkingShift;
use App\Models\ZktecoDevice;
use App\Services\SchoolUnitService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EmployeeController extends Controller
{
    protected SchoolUnitService $service;

    public function __construct(SchoolUnitService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of combined employees.
     */
    public function index(Request $request)
    {
        $schoolUnits = SchoolUnit::where('is_active', true)->get();
        $rawEmployees = $this->excludeMutatedOutRecords($this->service->getAllEmployees());
        $unitCounts = collect($rawEmployees)->groupBy('unit_id')->map->count();
        $activeTab = $request->query('tab') === 'mutations' ? 'mutations' : 'employees';
        $mutationCount = EmployeeMutation::count();
        
        $unit = $request->query('unit');

        // Extract unique positions (jabatan) from raw employee data, filtered by unit if specified
        $filteredEmployeesForPos = collect($rawEmployees);
        if (!empty($unit)) {
            $filteredEmployeesForPos = $filteredEmployeesForPos->filter(fn($emp) => ($emp['unit_id'] ?? '') == $unit);
        }

        $positions = $filteredEmployeesForPos
            ->map(function ($emp) {
                return $emp['position'] ?? $emp['subject_position'] ?? null;
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();
        
        $employeesCollection = collect($rawEmployees);

        // Apply search filter
        $search = $request->query('search');
        if (!empty($search)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($search) {
                return str_contains(strtolower($emp['name'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['email'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['nuptk_nip_nik'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['niy'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['subject_position'] ?? ''), strtolower($search));
            });
        }

        // Apply unit filter (di "Semua Unit", sembunyikan baris tautan unit agar tidak tampil ganda)
        $unit = $request->query('unit');
        if (!empty($unit)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($unit) {
                return ($emp['unit_id'] ?? '') == $unit;
            });
        } else {
            $employeesCollection = $employeesCollection->filter(function ($emp) {
                return empty($emp['is_linked_unit_employee']);
            });
        }

        // Apply position filter
        $position = $request->query('position');
        if (!empty($position)) {
            if (!$positions->contains($position)) {
                $position = null;
            } else {
                $employeesCollection = $employeesCollection->filter(function ($emp) use ($position) {
                    $empPos = $emp['position'] ?? $emp['subject_position'] ?? '';
                    return $empPos == $position;
                });
            }
        }

        // Apply status filter (Active, Leave, Inactive)
        $status = $request->query('status');
        if (!empty($status)) {
            $statusLower = strtolower($status);
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($statusLower) {
                $rawStatus = strtolower(trim((string)($emp['status'] ?? 'active')));
                if ($statusLower === 'active') {
                    return in_array($rawStatus, ['active', 'aktif', '1', 'true']);
                } elseif ($statusLower === 'leave') {
                    return in_array($rawStatus, ['leave', 'cuti']);
                } elseif ($statusLower === 'inactive') {
                    return in_array($rawStatus, ['inactive', 'nonaktif', '0', 'false']);
                }
                return $rawStatus === $statusLower;
            });
        }

        // Sort by unit name, then alphabetically by employee name (A-Z)
        $employeesCollection = $employeesCollection->sort(function ($a, $b) {
            $unitCompare = strcmp($a['unit_name'] ?? '', $b['unit_name'] ?? '');
            if ($unitCompare !== 0) {
                return $unitCompare;
            }
            return strcmp($a['name'] ?? '', $b['name'] ?? '');
        })->values();

        // Paginate
        $perPageRaw = $request->query('per_page', 50);
        $total = $employeesCollection->count();
        
        if ($perPageRaw === 'all') {
            $perPage = $total > 0 ? $total : 1;
        } else {
            $perPage = (int) $perPageRaw;
            if (!in_array($perPage, [10, 25, 50, 100, 500])) {
                $perPage = 50;
            }
        }
        
        $page = $request->query('page', 1);

        $allUsers = User::get(['id', 'email', 'role', 'central_employee_id']);
        $usersByCentralId = $allUsers->whereNotNull('central_employee_id')->keyBy('central_employee_id');
        $usersByEmail = $allUsers->keyBy(fn ($u) => strtolower((string) $u->email));

        $pageItems = $employeesCollection->forPage($page, $perPage)->values()->map(function ($emp) use ($usersByCentralId, $usersByEmail) {
            if (!empty($emp['is_central'])) {
                $acc = $usersByCentralId->get((int) ($emp['id'] ?? 0));
                if (!$acc && !empty($emp['email'])) {
                    $acc = $usersByEmail->get(strtolower((string) $emp['email']));
                }
                $emp['has_account'] = (bool) $acc;
                $emp['account_email'] = $acc?->email;
                $emp['account_role'] = $acc?->role;
            }
            return $emp;
        });

        $paginatedEmployees = new \Illuminate\Pagination\LengthAwarePaginator(
            $pageItems,
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $devices = ZktecoDevice::all();
        $workingShifts = WorkingShift::where('is_active', true)->orderBy('name')->get(['id', 'name', 'short_code', 'is_shift']);
        $bonusSchemas = BonusSchema::where('is_active', true)->orderBy('name')->get(['id', 'name', 'calculation_mode']);
        $mutations = $activeTab === 'mutations'
            ? $this->buildMutationsQuery($request)->paginate(25)->withQueryString()
            : null;

        return mobile_view('employees.index', [
            'employees' => $paginatedEmployees,
            'schoolUnits' => $schoolUnits,
            'devices' => $devices,
            'workingShifts' => $workingShifts,
            'bonusSchemas' => $bonusSchemas,
            'positions' => $positions,
            'position' => $position,
            'status' => $status,
            'unitCounts' => $unitCounts,
            'rawEmployees' => $rawEmployees,
            'activeTab' => $activeTab,
            'mutations' => $mutations,
            'mutationCount' => $mutationCount,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $rawEmployees = $this->excludeMutatedOutRecords($this->service->getAllEmployees());
        $employeesCollection = collect($rawEmployees);

        $search = $request->query('search');
        if (!empty($search)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($search) {
                return str_contains(strtolower($emp['name'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['email'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['nuptk_nip_nik'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['niy'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['subject_position'] ?? ''), strtolower($search));
            });
        }

        $unitId = $request->query('unit');
        $unitName = 'Semua Unit';
        if (!empty($unitId)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($unitId) {
                return ($emp['unit_id'] ?? '') == $unitId;
            });
            $unitModel = SchoolUnit::find($unitId);
            if ($unitModel) {
                $unitName = $unitModel->name;
            }
        } else {
            $employeesCollection = $employeesCollection->filter(function ($emp) {
                return empty($emp['is_linked_unit_employee']);
            });
        }

        $position = $request->query('position');
        if (!empty($position)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($position) {
                $empPos = $emp['position'] ?? $emp['subject_position'] ?? '';
                return $empPos == $position;
            });
        }

        $status = $request->query('status');
        if (!empty($status)) {
            $statusLower = strtolower($status);
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($statusLower) {
                $rawStatus = strtolower(trim((string)($emp['status'] ?? 'active')));
                if ($statusLower === 'active') {
                    return in_array($rawStatus, ['active', 'aktif', '1', 'true']);
                } elseif ($statusLower === 'leave') {
                    return in_array($rawStatus, ['leave', 'cuti']);
                } elseif ($statusLower === 'inactive') {
                    return in_array($rawStatus, ['inactive', 'nonaktif', '0', 'false']);
                }
                return $rawStatus === $statusLower;
            });
        }

        // Sort by unit name, then alphabetically by employee name (A-Z)
        $employeesCollection = $employeesCollection->sort(function ($a, $b) {
            $unitCompare = strcmp($a['unit_name'] ?? '', $b['unit_name'] ?? '');
            if ($unitCompare !== 0) {
                return $unitCompare;
            }
            return strcmp($a['name'] ?? '', $b['name'] ?? '');
        })->values();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $headers = [
            'No', 'Unit Sekolah', 'Gelar Depan', 'Nama Lengkap (Tanpa Gelar)', 'Gelar Belakang',
            'Email', 'Tipe Pegawai', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir',
            'NIK', 'NIY', 'NUPTK', 'No UKG', 'NRG', 'Pangkat/Golongan',
            'Pendidikan Terakhir', 'Jurusan', 'Jabatan Utama', 'Jabatan Tambahan',
            'Tanggal Mulai Tugas', 'Status Kepegawaian', 'Tanggal Diangkat',
            'Tanggal SK Terakhir', 'Nomor SK Terakhir', 'Masa Kerja Golongan',
            'Alamat', 'No. HP/WA', 'Catatan Tambahan', 'ID ZKTeco (PIN)', 'Status Keaktifan'
        ];

        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }

        $row = 2;
        $no = 1;
        foreach ($employeesCollection as $emp) {
            $rawName = $emp['name'] ?? '';
            $nameWithoutTitles = $emp['raw_name'] ?? $rawName;
            $genderText = ($emp['gender'] ?? '') === 'Female' ? 'Perempuan' : 'Laki-laki';
            
            $statusText = 'Aktif';
            if (($emp['status'] ?? '') == 'Leave') $statusText = 'Cuti';
            if (($emp['status'] ?? '') == 'Inactive') $statusText = 'Nonaktif';

            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $emp['unit_name'] ?? '');
            $sheet->setCellValue('C' . $row, $emp['front_title'] ?? '');
            $sheet->setCellValue('D' . $row, $nameWithoutTitles);
            $sheet->setCellValue('E' . $row, $emp['back_title'] ?? '');
            $sheet->setCellValue('F' . $row, $emp['email'] ?? '');
            $sheet->setCellValue('G' . $row, $emp['employee_type']['name'] ?? '');
            $sheet->setCellValue('H' . $row, $genderText);
            $sheet->setCellValue('I' . $row, $emp['birth_place'] ?? '');
            $sheet->setCellValue('J' . $row, $emp['birth_date'] ?? '');
            $sheet->setCellValue('K' . $row, $emp['nik'] ?? '');
            $sheet->setCellValue('L' . $row, $emp['niy'] ?? '');
            $sheet->setCellValue('M' . $row, $emp['nuptk'] ?? '');
            $sheet->setCellValue('N' . $row, $emp['no_ukg'] ?? '');
            $sheet->setCellValue('O' . $row, $emp['nrg'] ?? '');
            $sheet->setCellValue('P' . $row, $emp['pangkat_golongan'] ?? '');
            $sheet->setCellValue('Q' . $row, $emp['last_education'] ?? '');
            $sheet->setCellValue('R' . $row, $emp['major'] ?? '');
            $sheet->setCellValue('S' . $row, $emp['position'] ?? '');
            $sheet->setCellValue('T' . $row, $emp['additional_position'] ?? '');
            $sheet->setCellValue('U' . $row, $emp['task_start_date'] ?? '');
            $sheet->setCellValue('V' . $row, $emp['employment_status'] ?? '');
            $sheet->setCellValue('W' . $row, $emp['appointment_date'] ?? '');
            $sheet->setCellValue('X' . $row, $emp['last_sk_date'] ?? '');
            $sheet->setCellValue('Y' . $row, $emp['last_sk_number'] ?? '');
            $sheet->setCellValue('Z' . $row, $emp['work_period'] ?? '');
            $sheet->setCellValue('AA' . $row, $emp['address'] ?? '');
            $sheet->setCellValue('AB' . $row, $emp['phone'] ?? '');
            $sheet->setCellValue('AC' . $row, $emp['notes'] ?? '');
            $sheet->setCellValue('AD' . $row, $emp['zkteco_uid'] ?? '');
            $sheet->setCellValue('AE' . $row, $statusText);
            $row++;
        }

        foreach (range(1, count($headers)) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $fileName = 'Data Pegawai - ' . $unitName . '.xlsx';


        if ($request->filled('download_token')) {
            setcookie('download_token', $request->query('download_token'), time() + 60, '/', '', false, false);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'. $fileName .'"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function exportPdf(Request $request)
    {
        ini_set('memory_limit', '512M');
        $rawEmployees = $this->excludeMutatedOutRecords($this->service->getAllEmployees());
        $employeesCollection = collect($rawEmployees);

        $search = $request->query('search');
        if (!empty($search)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($search) {
                return str_contains(strtolower($emp['name'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['email'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['nuptk_nip_nik'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['niy'] ?? ''), strtolower($search))
                    || str_contains(strtolower($emp['subject_position'] ?? ''), strtolower($search));
            });
        }

        $unitId = $request->query('unit');
        $unitName = 'Semua Unit';
        if (!empty($unitId)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($unitId) {
                return ($emp['unit_id'] ?? '') == $unitId;
            });
            $unitModel = SchoolUnit::find($unitId);
            if ($unitModel) {
                $unitName = $unitModel->name;
            }
        } else {
            $employeesCollection = $employeesCollection->filter(function ($emp) {
                return empty($emp['is_linked_unit_employee']);
            });
        }

        $position = $request->query('position');
        if (!empty($position)) {
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($position) {
                $empPos = $emp['position'] ?? $emp['subject_position'] ?? '';
                return $empPos == $position;
            });
        }

        $status = $request->query('status');
        if (!empty($status)) {
            $statusLower = strtolower($status);
            $employeesCollection = $employeesCollection->filter(function ($emp) use ($statusLower) {
                $rawStatus = strtolower(trim((string)($emp['status'] ?? 'active')));
                if ($statusLower === 'active') {
                    return in_array($rawStatus, ['active', 'aktif', '1', 'true']);
                } elseif ($statusLower === 'leave') {
                    return in_array($rawStatus, ['leave', 'cuti']);
                } elseif ($statusLower === 'inactive') {
                    return in_array($rawStatus, ['inactive', 'nonaktif', '0', 'false']);
                }
                return $rawStatus === $statusLower;
            });
        }

        // Sort by unit name, then alphabetically by employee name (A-Z)
        $employeesCollection = $employeesCollection->sort(function ($a, $b) {
            $unitCompare = strcmp($a['unit_name'] ?? '', $b['unit_name'] ?? '');
            if ($unitCompare !== 0) {
                return $unitCompare;
            }
            return strcmp($a['name'] ?? '', $b['name'] ?? '');
        })->values();

        $fileName = 'Data Pegawai - ' . $unitName . '.pdf';
        
        $pdf = Pdf::loadView('employees.pdf', [
            'employees' => $employeesCollection,
            'unitName' => $unitName
        ])->setPaper('a4', 'landscape');

        $response = $pdf->download($fileName);
        if ($request->filled('download_token')) {
            $response->headers->setCookie(cookie('download_token', $request->query('download_token'), 1, '/', null, false, false));
        }
        return $response;
    }

    /**
     * Show the form for creating a new employee (handled via modal on index).
     */
    public function create()
    {
        return redirect()->route('employees.index');
    }

    public function generateUid($unitId)
    {
        $unit = SchoolUnit::findOrFail($unitId);

        if (!$unit->isExternal()) {
            $prefix = 4000;
            $maxUid = $prefix;
            foreach (CentralEmployee::whereNotNull('zkteco_uid')->pluck('zkteco_uid') as $rawUid) {
                $uid = intval($rawUid);
                if ($uid >= $prefix && $uid < ($prefix + 1000) && $uid > $maxUid) {
                    $maxUid = $uid;
                }
            }
            $nextUid = $maxUid === $prefix ? $prefix + 1 : $maxUid + 1;

            return response()->json([
                'status' => 'success',
                'next_uid' => $nextUid,
            ]);
        }

        $unitNameLower = strtolower($unit->name);
        $prefix = 1000;
        if (str_contains($unitNameLower, 'paud')) {
            $prefix = 3000;
        } elseif (str_contains($unitNameLower, 'smp')) {
            $prefix = 2000;
        }

        $response = Http::timeout(5)->withHeaders([
            'X-API-TOKEN' => $unit->api_token,
            'Accept' => 'application/json',
        ])->get(rtrim($unit->api_url, '/') . '/employees');
        
        $maxUid = $prefix;
        
        if ($response->successful()) {
            $employees = $response->json('data') ?? [];
            foreach ($employees as $emp) {
                if (!empty($emp['zkteco_uid'])) {
                    $uid = intval($emp['zkteco_uid']);
                    // Check if uid is in the prefix block (e.g. 1000-1999)
                    if ($uid >= $prefix && $uid < ($prefix + 1000)) {
                        if ($uid > $maxUid) {
                            $maxUid = $uid;
                        }
                    }
                }
            }
        }
        
        // Next available UID
        $nextUid = $maxUid === $prefix ? $prefix + 1 : $maxUid + 1;
        
        return response()->json([
            'status' => 'success',
            'next_uid' => $nextUid
        ]);
    }

    /**
     * Store a newly created employee in the unit's database (or central DB for PIMPINAN).
     */
    public function store(Request $request)
    {
        $request->validate([
            'school_unit_id' => 'required|exists:school_units,id',
        ], [
            'school_unit_id.required' => 'Unit sekolah tujuan wajib dipilih.',
            'school_unit_id.exists' => 'Unit sekolah tujuan tidak valid.',
        ]);

        $unit = SchoolUnit::findOrFail($request->input('school_unit_id'));

        if (!$unit->isExternal()) {
            return $this->storeInternalEmployee($request, $unit);
        }

        $messages = [
            'school_unit_id.required' => 'Unit sekolah tujuan wajib dipilih.',
            'school_unit_id.exists' => 'Unit sekolah tujuan tidak valid.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'employee_type_code.required' => 'Tipe pegawai wajib dipilih.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'employment_status.required' => 'Status kepegawaian wajib dipilih.',
            'status.required' => 'Status keaktifan wajib dipilih.',
        ];

        $request->validate([
            'school_unit_id' => 'required|exists:school_units,id',
            'employee_type_code' => 'required|string',
            'front_title' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'gender' => 'required|in:Male,Female,L,P',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'nik' => 'nullable|string|max:255',
            'niy' => 'nullable|string|max:255',
            'nuptk' => 'nullable|string|max:255',
            'no_ukg' => 'nullable|string|max:255',
            'nrg' => 'nullable|string|max:255',
            'pangkat_golongan' => 'nullable|string|max:255',
            'last_education' => 'nullable|string|max:255',
            'major' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'additional_position' => 'nullable|string|max:255',
            'task_start_date' => 'nullable|date',
            'employment_status' => 'nullable|string|max:255',
            'appointment_date' => 'nullable|date',
            'last_sk_date' => 'nullable|date',
            'last_sk_number' => 'nullable|string|max:255',
            'work_period' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'zkteco_uid' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
            'status' => 'required|in:Active,Leave,Inactive',
            'zkteco_device_ids' => 'nullable|array',
            'zkteco_device_ids.*' => 'exists:zkteco_devices,id',
        ], $messages);

        $attSettings = $this->extractValidatedAttendanceSettings($request);

        // Prepare request body for the unit API (determine unit dynamically)
        $unitNameLower = strtolower($unit->name);
        if (str_contains($unitNameLower, 'paud')) {
            $unitCode = 'paud';
        } elseif (str_contains($unitNameLower, 'sd')) {
            $unitCode = 'sd';
        } elseif (str_contains($unitNameLower, 'smp')) {
            $unitCode = 'smp';
        } else {
            $unitCode = 'sd';
        }

        $apiData = $request->only([
            'front_title', 'back_title', 'employee_type_code', 'name', 'email', 'gender', 'birth_place', 'birth_date',
            'nik', 'niy', 'nuptk', 'no_ukg', 'nrg', 'pangkat_golongan', 'last_education', 'major',
            'position', 'additional_position', 'task_start_date', 'employment_status',
            'appointment_date', 'last_sk_date', 'last_sk_number', 'work_period', 'address', 'phone', 'notes',
            'zkteco_uid', 'status'
        ]);
        $apiData['unit'] = $unitCode;

        // Call the unit's API
        $req = Http::timeout(5)->withHeaders([
            'X-API-TOKEN' => $unit->api_token,
            'Accept' => 'application/json',
        ]);

        if ($request->hasFile('photo')) {
            $req = $req->attach(
                'photo',
                file_get_contents($request->file('photo')->getRealPath()),
                $request->file('photo')->getClientOriginalName()
            );
        }

        $response = $req->post(rtrim($unit->api_url, '/') . '/employees', $apiData);

        if ($response->successful()) {
            $createdEmpId = (int) ($response->json('data.id') ?? $response->json('id') ?? 0);
            if ($createdEmpId > 0) {
                $this->persistAttendanceSettings((int) $unit->id, $createdEmpId, $attSettings);
            }

            $this->forgetEmployeeCaches();
            if ($attSettings !== null) {
                $this->syncZktecoDevices(
                    $request->input('zkteco_uid'),
                    $apiData['name'],
                    $attSettings['allow_machine_attendance'] ? $request->input('zkteco_device_ids', []) : [],
                    (bool) $attSettings['allow_machine_attendance']
                );
            }

            return redirect()->route('employees.index')
                ->with('success', "Pegawai berhasil ditambahkan ke unit {$unit->name}.");
        }

        if ($response->status() === 422) {
            $apiErrors = $response->json('errors') ?? [];
            return redirect()->back()
                ->withInput()
                ->withErrors($apiErrors);
        }

        $errorMsg = $response->json('message') ?? 'Gagal menambahkan pegawai ke unit sekolah.';
        return redirect()->back()
            ->withInput()
            ->withErrors(['api_error' => $errorMsg]);
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit($unitId, $id)
    {
        $unit = SchoolUnit::findOrFail($unitId);

        if (!$unit->isExternal()) {
            $central = CentralEmployee::where('school_unit_id', $unitId)
                ->with(['diplomas', 'linkedSchoolUnit'])
                ->findOrFail($id);

            $linkedEmp = null;
            if ($central->isLinkedUnitEmployee()) {
                $unitEmps = $this->service->getUnitEmployees($central->linked_school_unit_id);
                $linkedEmp = collect($unitEmps)->firstWhere('id', (int) $central->linked_employee_id);
            }

            $employee = $central->toHrdArray($unit, $linkedEmp);
            $effectiveUnitId = $central->isLinkedUnitEmployee()
                ? (int) $central->linked_school_unit_id
                : (int) $unit->id;
            $effectiveEmployeeId = $central->isLinkedUnitEmployee()
                ? (int) $central->linked_employee_id
                : (int) $central->id;
        } else {
            // Fetch all employees from the unit and find the specific one
            $response = Http::timeout(5)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->get(rtrim($unit->api_url, '/') . '/employees');

            if (!$response->successful()) {
                return redirect()->route('employees.index')
                    ->withErrors(['error' => "Gagal terhubung ke API unit {$unit->name}."]);
            }

            $employees = $response->json('data') ?? [];
            $employee = collect($employees)->firstWhere('id', (int) $id);

            if (!$employee) {
                return redirect()->route('employees.index')
                    ->withErrors(['error' => 'Pegawai tidak ditemukan pada unit sekolah terkait.']);
            }

            $parsedUrl = parse_url($unit->api_url);
            $baseUrl = ($parsedUrl['scheme'] ?? 'http') . '://' . ($parsedUrl['host'] ?? 'localhost');
            if (isset($parsedUrl['port'])) {
                $baseUrl .= ':' . $parsedUrl['port'];
            }

            $employee['unit_id'] = $unit->id;
            $employee['unit_name'] = $unit->name;
            $employee['unit_url'] = $baseUrl;
            $employee['is_central'] = false;
            $employee['is_linked_unit_employee'] = false;
            $employee['raw_name'] = $employee['raw_name'] ?? ($employee['name'] ?? '');
            $employee['employee_type_code'] = $employee['employee_type_code'] ?? ($employee['employee_type']['code'] ?? '');
            if (empty($employee['photo_url']) && !empty($employee['photo'])) {
                $photoRel = ltrim((string) $employee['photo'], '/');
                $employee['photo_url'] = str_contains($photoRel, 'photos/')
                    ? rtrim($baseUrl, '/') . '/storage/' . $photoRel
                    : rtrim($baseUrl, '/') . '/storage/photos/' . $photoRel;
            }

            $effectiveUnitId = (int) $unit->id;
            $effectiveEmployeeId = (int) $id;
        }

        $attSettingRow = EmployeeAttendanceSetting::where('school_unit_id', $effectiveUnitId)
            ->where('employee_id', $effectiveEmployeeId)
            ->first();
        $employee = array_merge($employee, EmployeeAttendanceSetting::extractFlags($attSettingRow));

        $units = SchoolUnit::where('is_active', true)->get();
        $devices = ZktecoDevice::all();
        $employeeTypes = $this->resolveEmployeeTypesForUnit($unit);

        $mappedDeviceIds = [];
        if (!empty($employee['zkteco_uid'])) {
            $mappedDeviceIds = EmployeeDeviceMapping::where('zkteco_uid', $employee['zkteco_uid'])
                ->pluck('zkteco_device_id')
                ->toArray();
        }
        $employee['zkteco_device_ids'] = $mappedDeviceIds;

        return mobile_view('employees.edit', compact('employee', 'unit', 'id', 'units', 'devices', 'mappedDeviceIds', 'employeeTypes'));
    }

    /**
     * Update the specified employee in the unit's database (or central DB for PIMPINAN).
     */
    public function update(Request $request, $unitId, $id)
    {
        $unit = SchoolUnit::findOrFail($unitId);
        if (!$unit->isExternal()) {
            return $this->updateInternalEmployee($request, $unit, (int) $id);
        }

        $messages = [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'employee_type_code.required' => 'Tipe pegawai wajib dipilih.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'employment_status.required' => 'Status kepegawaian wajib dipilih.',
            'status.required' => 'Status keaktifan wajib dipilih.',
        ];

        $request->validate([
            'employee_type_code' => 'required|string',
            'front_title' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'gender' => 'required|in:Male,Female,L,P',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'nik' => 'nullable|string|max:255',
            'niy' => 'nullable|string|max:255',
            'nuptk' => 'nullable|string|max:255',
            'no_ukg' => 'nullable|string|max:255',
            'nrg' => 'nullable|string|max:255',
            'pangkat_golongan' => 'nullable|string|max:255',
            'last_education' => 'nullable|string|max:255',
            'major' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'additional_position' => 'nullable|string|max:255',
            'task_start_date' => 'nullable|date',
            'employment_status' => 'nullable|string|max:255',
            'appointment_date' => 'nullable|date',
            'last_sk_date' => 'nullable|date',
            'last_sk_number' => 'nullable|string|max:255',
            'work_period' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'zkteco_uid' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
            'status' => 'required|in:Active,Leave,Inactive',
            'zkteco_device_ids' => 'nullable|array',
            'zkteco_device_ids.*' => 'exists:zkteco_devices,id',
        ], $messages);

        $attSettings = $this->extractValidatedAttendanceSettings($request);

        $unitNameLower = strtolower($unit->name);
        if (str_contains($unitNameLower, 'paud')) {
            $unitCode = 'paud';
        } elseif (str_contains($unitNameLower, 'sd')) {
            $unitCode = 'sd';
        } elseif (str_contains($unitNameLower, 'smp')) {
            $unitCode = 'smp';
        } else {
            $unitCode = 'sd';
        }

                $apiData = $request->only([
            'front_title', 'back_title', 'employee_type_code', 'name', 'email', 'gender', 'birth_place', 'birth_date',
            'nik', 'niy', 'nuptk', 'no_ukg', 'nrg', 'pangkat_golongan', 'last_education', 'major',
            'position', 'additional_position', 'task_start_date', 'employment_status',
            'appointment_date', 'last_sk_date', 'last_sk_number', 'work_period', 'address', 'phone', 'notes',
            'zkteco_uid', 'status'
        ]);
        $apiData['unit'] = $unitCode;

        // Call the unit's API
        $req = Http::timeout(5)->withHeaders([
            'X-API-TOKEN' => $unit->api_token,
            'Accept' => 'application/json',
        ]);

        if ($request->hasFile('photo')) {
            $req = $req->attach(
                'photo',
                file_get_contents($request->file('photo')->getRealPath()),
                $request->file('photo')->getClientOriginalName()
            );
            // Spoof PUT method for multipart uploads
            $apiData['_method'] = 'PUT';
            $response = $req->post(rtrim($unit->api_url, '/') . '/employees/' . $id, $apiData);
        } else {
            $response = $req->put(rtrim($unit->api_url, '/') . '/employees/' . $id, $apiData);
        }

        if ($response->successful()) {
            $this->persistAttendanceSettings((int) $unit->id, (int) $id, $attSettings);
            $this->forgetEmployeeCaches();

            if ($attSettings !== null) {
                $this->syncZktecoDevices(
                    $request->input('zkteco_uid'),
                    $apiData['name'],
                    $attSettings['allow_machine_attendance'] ? $request->input('zkteco_device_ids', []) : [],
                    (bool) $attSettings['allow_machine_attendance']
                );
            }

            $msg = "Data pegawai berhasil diperbarui di unit {$unit->name}.";
            if ($request->input('_redirect_to') === 'employees.index') {
                return redirect()->route('employees.index')->with('success', $msg);
            }
            return redirect()->back()->with('success', $msg);
        }

        if ($response->status() === 422) {
            $apiErrors = $response->json('errors') ?? [];
            return redirect()->back()
                ->withInput()
                ->withErrors($apiErrors);
        }

        $errorMsg = $response->json('message') ?? 'Gagal memperbarui data pegawai.';
        return redirect()->back()
            ->withInput()
            ->withErrors(['api_error' => $errorMsg]);
    }

    /**
     * Remove the specified employee from the unit's database.
     */
    public function destroy(Request $request, $unitId, $id)
    {
        $unit = SchoolUnit::findOrFail($unitId);

        if (!$unit->isExternal()) {
            $central = CentralEmployee::where('school_unit_id', $unitId)->with('diplomas')->findOrFail($id);

            if (!$central->isLinkedUnitEmployee()) {
                $uid = $central->zkteco_uid ?: $request->input('zkteco_uid');
                if ($uid) {
                    $mappings = EmployeeDeviceMapping::where('zkteco_uid', $uid)->get();
                    foreach ($mappings as $mapping) {
                        AdmsCommand::create([
                            'zkteco_device_id' => $mapping->zkteco_device_id,
                            'command_string' => "DATA DELETE USERINFO PIN={$uid}",
                        ]);
                    }
                    EmployeeDeviceMapping::where('zkteco_uid', $uid)->delete();
                }

                if ($central->photo && Storage::disk('public')->exists($central->photo)) {
                    Storage::disk('public')->delete($central->photo);
                }

                foreach ($central->diplomas as $diploma) {
                    if ($diploma->file_path && Storage::disk('public')->exists($diploma->file_path)) {
                        Storage::disk('public')->delete($diploma->file_path);
                    }
                }
            }

            if ($central->isLinkedUnitEmployee()) {
                $central->delete();
            } else {
                $central->forceDelete();
            }
            $this->forgetEmployeeCaches();

            return redirect()->back()
                ->with('success', "Pegawai berhasil dihapus dari unit {$unit->name}.");
        }

        $zkteco_uid = $request->input('zkteco_uid');

        // Call the unit's API to delete the employee
        $deleteResponse = Http::timeout(5)->withHeaders([
            'X-API-TOKEN' => $unit->api_token,
            'Accept' => 'application/json',
        ])->delete(rtrim($unit->api_url, '/') . '/employees/' . $id);

        if ($deleteResponse->successful()) {
            \Illuminate\Support\Facades\Cache::forget('sd_employees_all');
            \Illuminate\Support\Facades\Cache::forget('hrd_employees_all');
            // Jika berhasil dihapus di aplikasi, antrekan perintah hapus ke mesin
            if ($zkteco_uid) {
                $mappings = EmployeeDeviceMapping::where('zkteco_uid', $zkteco_uid)->get();
                foreach ($mappings as $mapping) {
                    AdmsCommand::create([
                        'zkteco_device_id' => $mapping->zkteco_device_id,
                        'command_string' => "DATA DELETE USERINFO PIN={$zkteco_uid}"
                    ]);
                }
                // Hapus memori mapping
                EmployeeDeviceMapping::where('zkteco_uid', $zkteco_uid)->delete();
            }

            return redirect()->back()
                ->with('success', "Pegawai berhasil dihapus dari unit {$unit->name}.");
        }

        return redirect()->back()
            ->withErrors(['error' => "Gagal menghapus pegawai dari unit {$unit->name}."]);
    }

    /**
     * Download XLSX format template for employees import.
     */
        public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers for 28 fields + unit
        $headers = [
            'Gelar Depan', 'Nama Lengkap', 'Gelar Belakang', 'Email', 'Kode Tipe Pegawai (teacher/employee)', 'Unit Sekolah (paud/sd/smp)',
            'Jenis Kelamin (L/P)', 'Tempat Lahir', 'Tanggal Lahir (YYYY-MM-DD)', 
            'NIK', 'NIY', 'NUPTK', 'No UKG', 'NRG', 'Pangkat/Golongan', 
            'Pendidikan Terakhir', 'Jurusan', 'Jabatan Utama', 'Jabatan Tambahan', 
            'Tanggal Mulai Tugas (YYYY-MM-DD)', 'Status Kepegawaian', 'Tanggal Diangkat (YYYY-MM-DD)', 
            'Tanggal SK Terakhir (YYYY-MM-DD)', 'Nomor SK Terakhir', 'Masa Kerja Golongan', 
            'Alamat', 'No. HP/WA', 'Catatan Tambahan', 'ID ZKTeco (Alfanumerik)', 'Status (Active/Leave/Inactive)'
        ];

        $example = [
            'Dr.', 'Budi Santoso', 'S.Pd.', 'budi@example.com', 'teacher', 'sd',
            'L', 'Malang', '1985-01-01',
            '3573010101850001', '12345678', '198501012010121002', '201501234567', '-', 'Penata Muda / III.a',
            'S1 Pendidikan Matematika', 'Matematika', 'Guru Kelas', 'Wali Kelas',
            '2010-07-01', 'GTY', '2010-07-01',
            '2020-01-01', '012/SK/SANS/2020', '10 Tahun 6 Bulan',
            'Jl. Veteran No. 123, Malang', '081234567890', 'Guru berprestasi tingkat provinsi', '', 'Active'
        ];

        foreach ($headers as $colIndex => $header) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '1', $header);
        }

        foreach ($example as $colIndex => $val) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
            $sheet->setCellValue($colLetter . '2', $val);
        }

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $headerRange = 'A1:' . $lastCol . '1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');

        foreach (range(1, count($headers)) as $colIndex) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'template_pegawai.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Import employees from uploaded XLSX file.
     */
        public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls',
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        // Remove header row
        array_shift($rows);

        $importedCount = 0;
        $errors = [];

        $activeUnits = SchoolUnit::where('is_active', true)->get();

        foreach ($rows as $index => $row) {
            // Skip empty rows (must have name)
            if (empty($row[1])) {
                continue;
            }

            $unitCode = strtolower(trim($row[5] ?? ''));
            $unit = $activeUnits->first(function ($u) use ($unitCode) {
                $name = strtolower($u->name);
                if (in_array($unitCode, ['yayasan', 'pimpinan'], true) && (!$u->isExternal() || str_contains($name, 'yayasan') || str_contains($name, 'pimpinan'))) return true;
                if ($unitCode === 'paud' && str_contains($name, 'paud')) return true;
                if ($unitCode === 'sd' && str_contains($name, 'sd')) return true;
                if ($unitCode === 'smp' && str_contains($name, 'smp')) return true;
                return false;
            });

            if (!$unit) {
                $errors[] = "Baris " . ($index + 2) . ": Unit sekolah '{$unitCode}' tidak terdaftar atau tidak aktif di sistem pusat.";
                continue;
            }

            // Map variables based on new 28 columns template
            $gender_raw = !empty($row[6]) ? trim($row[6]) : 'Male';
            if (strtoupper($gender_raw) === 'L' || strtolower($gender_raw) === 'laki-laki' || strtolower($gender_raw) === 'male') {
                $gender = 'Male';
            } elseif (strtoupper($gender_raw) === 'P' || strtolower($gender_raw) === 'perempuan' || strtolower($gender_raw) === 'female') {
                $gender = 'Female';
            } else {
                $gender = 'Male';
            }

            $status_raw = !empty($row[29]) ? trim($row[29]) : 'Active';
            if (strtolower($status_raw) == 'active') {
                $status = 'Active';
            } elseif (strtolower($status_raw) == 'leave') {
                $status = 'Leave';
            } else {
                $status = 'Inactive';
            }

            $apiData = [
                'front_title' => !empty($row[0]) ? trim($row[0]) : null,
                'name' => trim($row[1]),
                'back_title' => !empty($row[2]) ? trim($row[2]) : null,
                'email' => !empty($row[3]) ? trim($row[3]) : null,
                'employee_type_code' => !empty($row[4]) ? strtolower(trim($row[4])) : 'employee',
                'unit' => $unitCode,
                'gender' => $gender,
                'birth_place' => !empty($row[7]) ? trim($row[7]) : null,
                'birth_date' => !empty($row[8]) ? (date('Y-m-d', strtotime(trim($row[8]))) ?: null) : null,
                'nik' => !empty($row[9]) ? trim($row[9]) : null,
                'niy' => !empty($row[10]) ? trim($row[10]) : null,
                'nuptk' => !empty($row[11]) ? trim($row[11]) : null,
                'no_ukg' => !empty($row[12]) ? trim($row[12]) : null,
                'nrg' => !empty($row[13]) ? trim($row[13]) : null,
                'pangkat_golongan' => !empty($row[14]) ? trim($row[14]) : null,
                'last_education' => !empty($row[15]) ? trim($row[15]) : null,
                'major' => !empty($row[16]) ? trim($row[16]) : null,
                'position' => !empty($row[17]) ? trim($row[17]) : null,
                'additional_position' => !empty($row[18]) ? trim($row[18]) : null,
                'task_start_date' => !empty($row[19]) ? (date('Y-m-d', strtotime(trim($row[19]))) ?: null) : null,
                'employment_status' => !empty($row[20]) ? trim($row[20]) : null,
                'appointment_date' => !empty($row[21]) ? (date('Y-m-d', strtotime(trim($row[21]))) ?: null) : null,
                'last_sk_date' => !empty($row[22]) ? (date('Y-m-d', strtotime(trim($row[22]))) ?: null) : null,
                'last_sk_number' => !empty($row[23]) ? trim($row[23]) : null,
                'work_period' => !empty($row[24]) ? trim($row[24]) : null,
                'address' => !empty($row[25]) ? trim($row[25]) : null,
                'phone' => !empty($row[26]) ? trim($row[26]) : null,
                'notes' => !empty($row[27]) ? trim($row[27]) : null,
                'zkteco_uid' => !empty($row[28]) ? trim($row[28]) : null,
                'status' => $status,
            ];

            if (!$unit->isExternal()) {
                CentralEmployee::create([
                    'school_unit_id' => $unit->id,
                    'front_title' => $apiData['front_title'],
                    'name' => $apiData['name'],
                    'back_title' => $apiData['back_title'],
                    'email' => $apiData['email'],
                    'employee_type_code' => $apiData['employee_type_code'] ?: 'management',
                    'gender' => $apiData['gender'],
                    'birth_place' => $apiData['birth_place'],
                    'birth_date' => $apiData['birth_date'],
                    'nik' => $apiData['nik'],
                    'niy' => $apiData['niy'],
                    'nuptk' => $apiData['nuptk'],
                    'no_ukg' => $apiData['no_ukg'],
                    'nrg' => $apiData['nrg'],
                    'pangkat_golongan' => $apiData['pangkat_golongan'],
                    'last_education' => $apiData['last_education'],
                    'major' => $apiData['major'],
                    'position' => $apiData['position'],
                    'additional_position' => $apiData['additional_position'],
                    'task_start_date' => $apiData['task_start_date'],
                    'employment_status' => $apiData['employment_status'],
                    'appointment_date' => $apiData['appointment_date'],
                    'last_sk_date' => $apiData['last_sk_date'],
                    'last_sk_number' => $apiData['last_sk_number'],
                    'work_period' => $apiData['work_period'],
                    'address' => $apiData['address'],
                    'phone' => $apiData['phone'],
                    'notes' => $apiData['notes'],
                    'zkteco_uid' => $apiData['zkteco_uid'],
                    'status' => $apiData['status'],
                ]);
                $importedCount++;
                continue;
            }

            $req = Http::timeout(5)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ]);
            
            $response = $req->post(rtrim($unit->api_url, '/') . '/employees', $apiData);
            
            if ($response->successful()) {
                $importedCount++;
            } else {
                $errorMessage = 'Gagal menyimpan ke server unit.';
                if ($response->status() === 422) {
                    $resData = $response->json();
                    if (isset($resData['errors'])) {
                        $errs = [];
                        foreach ($resData['errors'] as $fieldErrs) {
                            $errs = array_merge($errs, $fieldErrs);
                        }
                        $errorMessage = implode(', ', $errs);
                    }
                }
                $errors[] = "Baris " . ($index + 2) . " ({$apiData['name']}): " . $errorMessage;
            }
        }

        if ($importedCount > 0) {
            \Illuminate\Support\Facades\Cache::forget('sd_employees_all');
            \Illuminate\Support\Facades\Cache::forget('hrd_employees_all');
            $msg = "$importedCount pegawai berhasil diimpor.";
            if (count($errors) > 0) {
                return redirect()->back()->with('success', $msg)->with('import_errors', $errors);
            }
            return redirect()->back()->with('success', $msg);
        } else {
            return redirect()->back()->with('error', 'Tidak ada data yang berhasil diimpor.')->with('import_errors', $errors);
        }
    }

    /**
     * Fetch dynamic employee types from a school unit's API.
     */
    public function getEmployeeTypes($id)
    {
        $unit = SchoolUnit::findOrFail($id);

        return response()->json($this->resolveEmployeeTypesForUnit($unit));
    }

    /**
     * Resolve employee types list for a unit (shared by AJAX dropdown and standalone edit view).
     *
     * @return array<int, array{code: string, name: string}>
     */
    protected function resolveEmployeeTypesForUnit(SchoolUnit $unit): array
    {
        if (!$unit->isExternal()) {
            return [
                ['code' => 'management', 'name' => 'Manajemen'],
                ['code' => 'pimpinan', 'name' => 'Pimpinan'],
                ['code' => 'teacher', 'name' => 'Guru'],
                ['code' => 'employee', 'name' => 'Staf / Karyawan'],
            ];
        }

        try {
            $response = Http::timeout(3)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
                'Accept' => 'application/json',
            ])->get(rtrim($unit->api_url, '/') . '/employee-types');

            if ($response->successful() && is_array($response->json())) {
                return $response->json();
            }
        } catch (\Exception $e) {
            // Fallback to default types
        }

        return [
            ['code' => 'teacher', 'name' => 'Guru'],
            ['code' => 'employee', 'name' => 'Staf / Karyawan'],
            ['code' => 'management', 'name' => 'Manajemen'],
        ];
    }

    /**
     * Trigger manual synchronization (clear cache) for employees.
     */
    public function triggerSync(Request $request)
    {
        $this->forgetEmployeeCaches();
        return redirect()->back()->with('success', 'Cache data pegawai dibersihkan. Menarik ulang data pegawai dari seluruh unit sekolah secara instan.');
    }

    /**
     * Tampilkan daftar arsip ijazah PDF pegawai dari seluruh unit + PIMPINAN.
     */
    public function diplomas(Request $request)
    {
        $schoolUnits = SchoolUnit::where('is_active', true)->orderBy('name')->get();
        $rawEmployees = $this->excludeMutatedOutRecords($this->service->getAllEmployees());
        $collection = collect($rawEmployees);

        if ($request->filled('unit')) {
            $unitId = $request->query('unit');
            $collection = $collection->filter(fn ($emp) => (string) ($emp['unit_id'] ?? '') === (string) $unitId);
        } else {
            $collection = $collection->filter(fn ($emp) => empty($emp['is_linked_unit_employee']));
        }

        if ($request->filled('search')) {
            $search = strtolower($request->query('search'));
            $collection = $collection->filter(function ($emp) use ($search) {
                return str_contains(strtolower($emp['name'] ?? ''), $search)
                    || str_contains(strtolower($emp['niy'] ?? ''), $search)
                    || str_contains(strtolower($emp['position'] ?? ''), $search);
            });
        }

        $levels = CentralEmployeeDiploma::LEVELS;

        return mobile_view('employees.diplomas', [
            'employees' => $collection->sortBy('name')->values(),
            'schoolUnits' => $schoolUnits,
            'levels' => $levels,
        ]);
    }

    /**
     * Download atau pratinjau file PDF ijazah pegawai (internal central atau proxy unit).
     */
    public function downloadDiploma(Request $request, $unitId, $diplomaId)
    {
        $unit = SchoolUnit::findOrFail($unitId);
        $inline = $request->boolean('preview');

        if (!$unit->isExternal()) {
            $diploma = CentralEmployeeDiploma::with('centralEmployee')->findOrFail($diplomaId);
            if (!Storage::disk('public')->exists($diploma->file_path)) {
                abort(404, 'File ijazah tidak ditemukan di server.');
            }

            $filename = $diploma->original_filename ?: ('ijazah_' . $diploma->level . '.pdf');
            if ($inline) {
                return response()->file(Storage::disk('public')->path($diploma->file_path), [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . $filename . '"',
                ]);
            }

            return Storage::disk('public')->download($diploma->file_path, $filename);
        }

        try {
            $response = Http::timeout(10)->withHeaders([
                'X-API-TOKEN' => $unit->api_token,
            ])->get(rtrim($unit->api_url, '/') . '/diplomas/' . $diplomaId . '/download');

            if (!$response->successful()) {
                abort($response->status(), 'Gagal mengambil file ijazah dari unit.');
            }

            $disposition = $inline ? 'inline' : 'attachment';
            $filename = 'ijazah_' . $diplomaId . '.pdf';

            return response($response->body(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            ]);
        } catch (\Exception $e) {
            abort(502, 'Gagal terhubung ke server unit sekolah.');
        }
    }

    /**
     * Unggah / perbarui ijazah PDF untuk pegawai pusat (CentralEmployee) oleh HRD.
     */
    public function storeCentralDiploma(Request $request, $centralEmployeeId)
    {
        $central = CentralEmployee::findOrFail($centralEmployeeId);
        $validated = $request->validate([
            'level' => 'required|in:' . implode(',', array_keys(CentralEmployeeDiploma::LEVELS)),
            'institution_name' => 'nullable|string|max:255',
            'graduation_year' => 'nullable|string|max:10',
            'diploma_number' => 'nullable|string|max:255',
            'file' => 'required|file|mimes:pdf|mimetypes:application/pdf|max:5120',
        ], [
            'file.mimes' => 'File ijazah wajib berformat PDF.',
            'file.mimetypes' => 'File ijazah wajib berformat PDF.',
            'file.max' => 'Ukuran file ijazah maksimal 5 MB.',
        ]);

        $file = $request->file('file');
        $existing = CentralEmployeeDiploma::where('central_employee_id', $central->id)
            ->where('level', $validated['level'])
            ->first();

        if ($existing && $existing->file_path && Storage::disk('public')->exists($existing->file_path)) {
            Storage::disk('public')->delete($existing->file_path);
        }

        $filename = $validated['level'] . '_' . time() . '.pdf';
        $path = $file->storeAs('central-diplomas/' . $central->id, $filename, 'public');

        CentralEmployeeDiploma::updateOrCreate(
            ['central_employee_id' => $central->id, 'level' => $validated['level']],
            [
                'institution_name' => $validated['institution_name'] ?? null,
                'graduation_year' => $validated['graduation_year'] ?? null,
                'diploma_number' => $validated['diploma_number'] ?? null,
                'file_path' => $path,
                'original_filename' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'uploaded_at' => now(),
            ]
        );

        $this->forgetEmployeeCaches();

        return redirect()->back()->with('success', 'Ijazah PDF jenjang ' . strtoupper($validated['level']) . ' berhasil diunggah.');
    }

    /**
     * Hapus ijazah PDF milik pegawai pusat.
     */
    public function destroyCentralDiploma($diplomaId)
    {
        $diploma = CentralEmployeeDiploma::findOrFail($diplomaId);
        if ($diploma->file_path && Storage::disk('public')->exists($diploma->file_path)) {
            Storage::disk('public')->delete($diploma->file_path);
        }
        $diploma->delete();
        $this->forgetEmployeeCaches();

        return redirect()->back()->with('success', 'Berkas ijazah PDF berhasil dihapus.');
    }

    /**
     * Role non-super_admin yang boleh dibuatkan akun langsung dari data pegawai Yayasan.
     */
    protected const CENTRAL_ACCOUNT_ROLES = ['pimpinan', 'manajemen', 'kepala_sekolah', 'waka', 'hrd'];

    /**
     * Buat akun login HRD langsung untuk pegawai unit Yayasan yang belum memiliki akun.
     */
    public function createCentralAccount(Request $request, $unitId, $id)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat membuat akun login.');
        }

        $unit = SchoolUnit::findOrFail($unitId);
        if ($unit->isExternal()) {
            abort(404);
        }

        $central = CentralEmployee::where('school_unit_id', $unit->id)->findOrFail($id);

        if ($existingUser = $this->findCentralEmployeeAccount($central)) {
            return redirect()->back()->with('error', "Pegawai {$central->full_name} sudah memiliki akun login ({$existingUser->email}).");
        }

        $validated = $request->validate([
            'email' => 'required|email|max:255|unique:users,email',
            'role' => 'required|in:' . implode(',', self::CENTRAL_ACCOUNT_ROLES),
            'password' => 'required|string|min:8',
        ], [
            'email.required' => 'Email akun wajib diisi.',
            'email.email' => 'Format email akun tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar pada akun lain.',
            'role.required' => 'Hak akses (role) wajib dipilih.',
            'role.in' => 'Hak akses (role) tidak valid.',
            'password.required' => 'Password akun wajib diisi.',
            'password.min' => 'Password akun minimal 8 karakter.',
        ]);

        $user = $this->provisionCentralEmployeeAccount(
            $central,
            $validated['email'],
            $validated['password'],
            $validated['role']
        );

        $this->forgetEmployeeCaches();

        return redirect()->back()
            ->with('success', "Akun login ({$user->email}) berhasil dibuat untuk {$central->full_name}.");
    }

    protected function findCentralEmployeeAccount(CentralEmployee $central): ?User
    {
        $byId = User::where('central_employee_id', $central->id)->first();
        if ($byId) {
            return $byId;
        }

        if (!empty($central->email)) {
            return User::whereRaw('LOWER(email) = ?', [strtolower($central->email)])->first();
        }

        return null;
    }

    protected function validateOptionalCentralAccount(Request $request, ?string $fallbackEmail = null): ?array
    {
        if (!$request->boolean('create_account')) {
            return null;
        }

        if (!auth()->user()?->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat membuat akun login.');
        }

        $email = trim((string) ($request->input('account_email') ?: $fallbackEmail ?: ''));
        $request->merge(['account_email' => $email]);

        return $request->validate([
            'account_email' => 'required|email|max:255|unique:users,email',
            'account_role' => 'required|in:' . implode(',', self::CENTRAL_ACCOUNT_ROLES),
            'account_password' => 'required|string|min:8',
        ], [
            'account_email.required' => 'Email akun login wajib diisi saat membuat akun.',
            'account_email.email' => 'Format email akun login tidak valid.',
            'account_email.unique' => 'Email akun login sudah digunakan oleh akun lain.',
            'account_role.required' => 'Hak akses (role) akun wajib dipilih.',
            'account_role.in' => 'Hak akses (role) akun tidak valid.',
            'account_password.required' => 'Password akun login wajib diisi.',
            'account_password.min' => 'Password akun login minimal 8 karakter.',
        ]);
    }

    protected function provisionCentralEmployeeAccount(CentralEmployee $central, string $email, string $password, string $role): User
    {
        $user = User::create([
            'name' => $central->full_name ?: $central->name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
            'central_employee_id' => $central->id,
            'linked_school_unit_id' => $central->isLinkedUnitEmployee() ? $central->linked_school_unit_id : null,
            'linked_employee_id' => $central->isLinkedUnitEmployee() ? $central->linked_employee_id : null,
        ]);

        if (empty($central->email)) {
            $central->update(['email' => $email]);
        }

        return $user;
    }

    protected function storeInternalEmployee(Request $request, SchoolUnit $unit)
    {
        if ($request->input('pimpinan_mode') === 'linked') {
            $validated = $request->validate([
                'linked_school_unit_id' => 'required|exists:school_units,id',
                'linked_employee_id' => 'required|integer',
                'position' => 'nullable|string|max:255',
                'additional_position' => 'nullable|string|max:255',
                'notes' => 'nullable|string',
                'status' => 'nullable|in:Active,Leave,Inactive',
            ], [
                'linked_school_unit_id.required' => 'Unit asal pegawai wajib dipilih.',
                'linked_employee_id.required' => 'Pegawai unit yang ditautkan wajib dipilih.',
            ]);

            $sourceUnit = SchoolUnit::findOrFail($validated['linked_school_unit_id']);
            if (!$sourceUnit->isExternal()) {
                return redirect()->back()->withInput()->withErrors(['linked_school_unit_id' => 'Unit asal harus unit sekolah eksternal (PAUD/SD/SMP).']);
            }

            $existing = CentralEmployee::withTrashed()
                ->where('school_unit_id', $unit->id)
                ->where('linked_school_unit_id', $sourceUnit->id)
                ->where('linked_employee_id', $validated['linked_employee_id'])
                ->first();

            if ($existing && !$existing->trashed()) {
                return redirect()->back()->withInput()->withErrors(['linked_employee_id' => 'Pegawai unit tersebut sudah ditautkan di unit YAYASAN.']);
            }

            $sourceEmp = collect($this->service->getUnitEmployees($sourceUnit->id))
                ->firstWhere('id', (int) $validated['linked_employee_id']);

            if (!$sourceEmp) {
                return redirect()->back()->withInput()->withErrors(['linked_employee_id' => 'Data pegawai tidak ditemukan di unit asal.']);
            }

            $accountData = $this->validateOptionalCentralAccount($request, $sourceEmp['email'] ?? null);

            $payload = [
                'school_unit_id' => $unit->id,
                'linked_school_unit_id' => $sourceUnit->id,
                'linked_employee_id' => (int) $validated['linked_employee_id'],
                'name' => $sourceEmp['raw_name'] ?? $sourceEmp['name'],
                'email' => $sourceEmp['email'] ?? ($accountData['account_email'] ?? null),
                'employee_type_code' => $sourceEmp['employee_type']['code'] ?? 'management',
                'gender' => $sourceEmp['gender'] ?? 'Male',
                'position' => ($validated['position'] ?? null) ?: ($sourceEmp['position'] ?? null),
                'additional_position' => $validated['additional_position'] ?? ($sourceEmp['additional_position'] ?? null),
                'notes' => $validated['notes'] ?? null,
                'zkteco_uid' => $sourceEmp['zkteco_uid'] ?? null,
                'status' => $validated['status'] ?? ($sourceEmp['status'] ?? 'Active'),
            ];

            $createdUser = null;
            DB::transaction(function () use ($existing, $unit, $sourceUnit, $validated, $payload, $accountData, &$createdUser) {
                if ($existing) {
                    $existing->restore();
                    $existing->update($payload);
                    $central = $existing->fresh();
                } else {
                    // getUnitEmployees() di atas dapat memicu auto-sync Pimpinan saat cache kosong; hindari duplikasi baris.
                    $autoSynced = CentralEmployee::withTrashed()
                        ->where('school_unit_id', $unit->id)
                        ->where('linked_school_unit_id', $sourceUnit->id)
                        ->where('linked_employee_id', $validated['linked_employee_id'])
                        ->first();

                    if ($autoSynced) {
                        $autoSynced->restore();
                        $autoSynced->update($payload);
                        $central = $autoSynced->fresh();
                    } else {
                        $central = CentralEmployee::create($payload);
                    }
                }

                if ($accountData && !$this->findCentralEmployeeAccount($central)) {
                    $createdUser = $this->provisionCentralEmployeeAccount(
                        $central,
                        $accountData['account_email'],
                        $accountData['account_password'],
                        $accountData['account_role']
                    );
                }
            });

            $this->forgetEmployeeCaches();

            $msg = "Pegawai {$sourceEmp['name']} berhasil ditautkan ke unit {$unit->name} (tanpa data ganda).";
            if ($createdUser) {
                $msg .= " Akun login ({$createdUser->email}) juga berhasil dibuat.";
            }

            return redirect()->route('employees.index')->with('success', $msg);
        }

        $validated = $this->validateCentralBiodata($request);
        $attSettings = $this->extractValidatedAttendanceSettings($request);
        $accountData = $this->validateOptionalCentralAccount($request, $validated['email'] ?? null);
        if ($accountData && empty($validated['email'])) {
            $validated['email'] = $accountData['account_email'];
        }

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('central-employees/photos', 'public');
        }
        $validated['school_unit_id'] = $unit->id;
        $validated['gender'] = match (strtoupper((string) $validated['gender'])) {
            'L', 'MALE' => 'Male',
            'P', 'FEMALE' => 'Female',
            default => 'Male',
        };

        $central = null;
        $createdUser = null;
        DB::transaction(function () use ($validated, $accountData, &$central, &$createdUser) {
            $central = CentralEmployee::create($validated);
            if ($accountData) {
                $createdUser = $this->provisionCentralEmployeeAccount(
                    $central,
                    $accountData['account_email'],
                    $accountData['account_password'],
                    $accountData['account_role']
                );
            }
        });

        $this->persistAttendanceSettings((int) $unit->id, (int) $central->id, $attSettings);
        $this->forgetEmployeeCaches();
        if ($attSettings !== null) {
            $this->syncZktecoDevices(
                $validated['zkteco_uid'] ?? null,
                $central->name,
                $attSettings['allow_machine_attendance'] ? $request->input('zkteco_device_ids', []) : [],
                (bool) $attSettings['allow_machine_attendance']
            );
        }

        $msg = "Pegawai pusat {$central->full_name} berhasil ditambahkan ke unit {$unit->name}.";
        if ($createdUser) {
            $msg .= " Akun login ({$createdUser->email}) siap digunakan.";
        }

        return redirect()->route('employees.index')->with('success', $msg);
    }

    protected function updateInternalEmployee(Request $request, SchoolUnit $unit, int $id)
    {
        $central = CentralEmployee::where('school_unit_id', $unit->id)->findOrFail($id);

        if ($central->isLinkedUnitEmployee()) {
            $validated = $request->validate([
                'position' => 'nullable|string|max:255',
                'additional_position' => 'nullable|string|max:255',
                'notes' => 'nullable|string',
                'status' => 'required|in:Active,Leave,Inactive',
            ]);
            $attSettings = $this->extractValidatedAttendanceSettings($request);

            $central->update($validated);
            if ($central->linked_school_unit_id && $central->linked_employee_id) {
                $this->persistAttendanceSettings(
                    (int) $central->linked_school_unit_id,
                    (int) $central->linked_employee_id,
                    $attSettings
                );
            }
            $this->forgetEmployeeCaches();

            $msg = "Data tautan {$central->name} di unit {$unit->name} berhasil diperbarui.";
            if ($request->input('_redirect_to') === 'employees.index') {
                return redirect()->route('employees.index')->with('success', $msg);
            }
            return redirect()->back()->with('success', $msg);
        }

        $validated = $this->validateCentralBiodata($request);
        $attSettings = $this->extractValidatedAttendanceSettings($request);
        $validated['gender'] = match (strtoupper((string) $validated['gender'])) {
            'L', 'MALE' => 'Male',
            'P', 'FEMALE' => 'Female',
            default => 'Male',
        };

        if ($request->hasFile('photo')) {
            if ($central->photo && Storage::disk('public')->exists($central->photo)) {
                Storage::disk('public')->delete($central->photo);
            }
            $validated['photo'] = $request->file('photo')->store('central-employees/photos', 'public');
        } else {
            unset($validated['photo']);
        }

        $central->update($validated);
        $this->persistAttendanceSettings((int) $unit->id, (int) $central->id, $attSettings);
        $this->forgetEmployeeCaches();
        if ($attSettings !== null) {
            $this->syncZktecoDevices(
                $validated['zkteco_uid'] ?? null,
                $central->name,
                $attSettings['allow_machine_attendance'] ? $request->input('zkteco_device_ids', []) : [],
                (bool) $attSettings['allow_machine_attendance']
            );
        }

        $msg = "Data pegawai pusat berhasil diperbarui di unit {$unit->name}.";
        if ($request->input('_redirect_to') === 'employees.index') {
            return redirect()->route('employees.index')->with('success', $msg);
        }
        return redirect()->back()->with('success', $msg);
    }

    protected function validateCentralBiodata(Request $request): array
    {
        return $request->validate([
            'employee_type_code' => 'required|string|max:50',
            'front_title' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'back_title' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'gender' => 'required|in:Male,Female,L,P',
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'nik' => 'nullable|string|max:255',
            'niy' => 'nullable|string|max:255',
            'nuptk' => 'nullable|string|max:255',
            'no_ukg' => 'nullable|string|max:255',
            'nrg' => 'nullable|string|max:255',
            'pangkat_golongan' => 'nullable|string|max:255',
            'last_education' => 'nullable|string|max:255',
            'major' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
            'additional_position' => 'nullable|string|max:255',
            'task_start_date' => 'nullable|date',
            'employment_status' => 'nullable|string|max:255',
            'appointment_date' => 'nullable|date',
            'last_sk_date' => 'nullable|date',
            'last_sk_number' => 'nullable|string|max:255',
            'work_period' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'zkteco_uid' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
            'status' => 'required|in:Active,Leave,Inactive',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'employee_type_code.required' => 'Tipe pegawai wajib dipilih.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'status.required' => 'Status keaktifan wajib dipilih.',
        ]);
    }

    /**
     * Validate and extract attendance method permissions (machine / app / check-in / check-out).
     * Only super_admin may configure or alter employee attendance permissions.
     *
     * @return ?array{
     *     allow_machine_attendance: bool,
     *     allow_app_attendance: bool,
     *     allow_app_checkin: bool,
     *     allow_app_checkout: bool
     * }
     */
    protected function extractValidatedAttendanceSettings(Request $request): ?array
    {
        if (! auth()->user()?->isSuperAdmin()) {
            return null;
        }

        $allowMachine = $request->has('allow_machine_attendance')
            ? $request->boolean('allow_machine_attendance')
            : true;
        $allowApp = $request->has('allow_app_attendance')
            ? $request->boolean('allow_app_attendance')
            : true;

        if (! $allowMachine && ! $allowApp) {
            throw ValidationException::withMessages([
                'allow_machine_attendance' => 'Pilih minimal satu metode absensi: Mesin (ZKTeco) atau Aplikasi.',
            ]);
        }

        $allowCheckin = $allowApp
            ? ($request->has('allow_app_checkin') ? $request->boolean('allow_app_checkin') : true)
            : false;
        $allowCheckout = $allowApp
            ? ($request->has('allow_app_checkout') ? $request->boolean('allow_app_checkout') : true)
            : false;

        if ($allowApp && ! $allowCheckin && ! $allowCheckout) {
            throw ValidationException::withMessages([
                'allow_app_checkin' => 'Pilih minimal Check-In atau Check-Out jika absensi melalui Aplikasi diaktifkan.',
            ]);
        }

        return [
            'allow_machine_attendance' => $allowMachine,
            'allow_app_attendance' => $allowApp,
            'allow_app_checkin' => $allowCheckin,
            'allow_app_checkout' => $allowCheckout,
        ];
    }

    protected function persistAttendanceSettings(int $unitId, int $employeeId, ?array $settings): void
    {
        if ($settings === null) {
            return;
        }

        EmployeeAttendanceSetting::syncForEmployee(
            $unitId,
            $employeeId,
            $settings['allow_machine_attendance'],
            $settings['allow_app_attendance'],
            $settings['allow_app_checkin'],
            $settings['allow_app_checkout']
        );
    }

    protected function syncZktecoDevices(?string $zktecoUid, string $name, array $deviceIds, bool $allowMachine = true): void
    {
        if (empty($zktecoUid)) {
            return;
        }

        if (! $allowMachine) {
            $existingMappings = EmployeeDeviceMapping::where('zkteco_uid', $zktecoUid)->get();
            foreach ($existingMappings as $mapping) {
                AdmsCommand::create([
                    'zkteco_device_id' => $mapping->zkteco_device_id,
                    'command_string' => "DATA DELETE USERINFO PIN={$zktecoUid}",
                ]);
            }
            EmployeeDeviceMapping::where('zkteco_uid', $zktecoUid)->delete();
            return;
        }

        EmployeeDeviceMapping::where('zkteco_uid', $zktecoUid)->delete();

        foreach ($deviceIds as $deviceId) {
            EmployeeDeviceMapping::create([
                'zkteco_uid' => $zktecoUid,
                'zkteco_device_id' => $deviceId,
            ]);

            AdmsCommand::create([
                'zkteco_device_id' => $deviceId,
                'command_string' => "DATA UPDATE USERINFO PIN={$zktecoUid}\tName={$name}",
            ]);
        }
    }

    /**
     * Redirect legacy /employees/mutations URL to the Mutasi tab inside Data Pegawai.
     */
    public function mutations(Request $request)
    {
        return redirect()->route('employees.index', array_merge(['tab' => 'mutations'], $request->query()));
    }

    /**
     * Shared query builder for employee mutation history filters.
     */
    protected function buildMutationsQuery(Request $request)
    {
        $query = EmployeeMutation::with(['fromSchoolUnit', 'toSchoolUnit', 'mutatedBy'])
            ->orderByDesc('mutation_date')
            ->orderByDesc('id');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('employee_name', 'like', "%{$search}%")
                  ->orWhere('employee_niy', 'like', "%{$search}%")
                  ->orWhere('employee_email', 'like', "%{$search}%")
                  ->orWhere('sk_number', 'like', "%{$search}%");
            });
        }

        if ($fromUnit = $request->query('from_unit')) {
            $query->where('from_school_unit_id', $fromUnit);
        }

        if ($toUnit = $request->query('to_unit')) {
            $query->where('to_school_unit_id', $toUnit);
        }

        return $query;
    }

    /**
     * Exclude archived Inactive employee records whose origin entry was superseded by a cross-unit mutation.
     */
    protected function excludeMutatedOutRecords(array $rawEmployees): array
    {
        $mutatedOriginKeys = EmployeeMutation::query()
            ->get(['from_school_unit_id', 'from_employee_id'])
            ->mapWithKeys(fn ($m) => [$m->from_school_unit_id . ':' . $m->from_employee_id => true]);

        return array_values(array_filter($rawEmployees, function ($emp) use ($mutatedOriginKeys) {
            if (!empty($emp['is_central'])) {
                return true;
            }

            $status = strtolower(trim((string) ($emp['status'] ?? 'active')));
            if (!in_array($status, ['inactive', 'nonaktif', '0', 'false'], true)) {
                return true;
            }

            $key = ($emp['unit_id'] ?? '') . ':' . ($emp['id'] ?? '');
            if ($mutatedOriginKeys->has($key)) {
                return false;
            }

            if (str_starts_with(trim((string) ($emp['notes'] ?? '')), '[Mutasi] Dipindahkan')) {
                return false;
            }

            return true;
        }));
    }

    /**
     * Mutate an employee from one external unit (PAUD/SD/SMP) to another external unit.
     */
    public function mutate(Request $request, $unitId, $id)
    {
        $fromUnit = SchoolUnit::findOrFail($unitId);

        if (!$fromUnit->isExternal()) {
            return redirect()->back()->withErrors([
                'mutate_error' => 'Mutasi unit hanya tersedia untuk pegawai unit PAUD, SD, atau SMP.',
            ]);
        }

        $validated = $request->validate([
            'to_school_unit_id' => 'required|exists:school_units,id|different:' . $fromUnit->id,
            'employee_type_code' => 'required|string|max:100',
            'position' => 'nullable|string|max:255',
            'additional_position' => 'nullable|string|max:255',
            'mutation_date' => 'required|date',
            'sk_number' => 'nullable|string|max:255',
            'working_shift_id' => 'nullable|exists:working_shifts,id',
            'bonus_schema_id' => 'nullable|exists:bonus_schemas,id',
            'notes' => 'nullable|string|max:1000',
        ], [
            'to_school_unit_id.required' => 'Unit tujuan wajib dipilih.',
            'to_school_unit_id.different' => 'Unit tujuan harus berbeda dengan unit asal.',
            'employee_type_code.required' => 'Tipe pegawai di unit tujuan wajib dipilih.',
            'mutation_date.required' => 'Tanggal efektif (TMT) mutasi wajib diisi.',
        ]);

        $toUnit = SchoolUnit::findOrFail($validated['to_school_unit_id']);
        if (!$toUnit->isExternal()) {
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => 'Unit tujuan harus berupa unit sekolah aktif (PAUD, SD, atau SMP).',
            ]);
        }

        if ((int) $fromUnit->id === (int) $toUnit->id) {
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => 'Unit tujuan tidak boleh sama dengan unit asal.',
            ]);
        }

        // 1. Fetch full snapshot from origin unit
        try {
            $snapshotResponse = Http::timeout(20)->withHeaders([
                'X-API-TOKEN' => $fromUnit->api_token,
                'Accept' => 'application/json',
            ])->get(rtrim($fromUnit->api_url, '/') . "/employees/{$id}/mutation-snapshot");
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => "Gagal menghubungi unit asal {$fromUnit->name}: " . $e->getMessage(),
            ]);
        }

        if (!$snapshotResponse->successful()) {
            $errMsg = $snapshotResponse->json('message') ?? "Gagal mengambil data pegawai dari unit {$fromUnit->name}.";
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => $errMsg,
            ]);
        }

        $snapshot = $snapshotResponse->json('data') ?? [];
        $sourceEmp = $snapshot['employee'] ?? [];
        if (empty($sourceEmp)) {
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => 'Snapshot data pegawai dari unit asal kosong.',
            ]);
        }

        $tmtFormatted = Carbon::parse($validated['mutation_date'])->format('d-m-Y');
        $incomingNote = "[Mutasi] Pindahan dari Unit {$fromUnit->name} per {$tmtFormatted}";
        if (!empty($validated['sk_number'])) {
            $incomingNote .= " (SK: {$validated['sk_number']})";
        }
        if (!empty($validated['notes'])) {
            $incomingNote .= " - {$validated['notes']}";
        }
        $existingNote = trim((string) ($sourceEmp['notes'] ?? ''));
        $destNotes = $existingNote !== '' ? ($incomingNote . "\n" . $existingNote) : $incomingNote;

        $destEmpPayload = $sourceEmp;
        $destEmpPayload['employee_type_code'] = $validated['employee_type_code'];
        $destEmpPayload['position'] = $request->filled('position') ? $validated['position'] : ($sourceEmp['position'] ?? null);
        $destEmpPayload['additional_position'] = $request->filled('additional_position') ? $validated['additional_position'] : ($sourceEmp['additional_position'] ?? null);
        $destEmpPayload['task_start_date'] = $validated['mutation_date'];
        $destEmpPayload['last_sk_date'] = $validated['mutation_date'];
        $destEmpPayload['last_sk_number'] = $request->filled('sk_number') ? $validated['sk_number'] : ($sourceEmp['last_sk_number'] ?? null);
        $destEmpPayload['notes'] = $destNotes;
        $destEmpPayload['status'] = 'Active';

        // 2. Push snapshot to destination unit (create new employee + diplomas + login user)
        try {
            $inResponse = Http::timeout(30)->withHeaders([
                'X-API-TOKEN' => $toUnit->api_token,
                'Accept' => 'application/json',
            ])->post(rtrim($toUnit->api_url, '/') . '/employees/mutate-in', [
                'employee' => $destEmpPayload,
                'photo' => $snapshot['photo'] ?? null,
                'diplomas' => $snapshot['diplomas'] ?? [],
                'user' => $snapshot['user'] ?? null,
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => "Gagal mengirim data ke unit tujuan {$toUnit->name}: " . $e->getMessage(),
            ]);
        }

        if (!$inResponse->successful()) {
            $errMsg = $inResponse->json('message') ?? "Gagal menyimpan pegawai ke unit tujuan {$toUnit->name}.";
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => $errMsg,
            ]);
        }

        $newEmp = $inResponse->json('data') ?? [];
        $newEmployeeId = (int) ($newEmp['id'] ?? 0);
        if ($newEmployeeId <= 0) {
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => "Unit tujuan {$toUnit->name} tidak mengembalikan ID pegawai baru.",
            ]);
        }

        // 3. Deactivate employee at origin unit without cascade deletion (roll back unit tujuan if this step fails)
        try {
            $outResponse = Http::timeout(20)->withHeaders([
                'X-API-TOKEN' => $fromUnit->api_token,
                'Accept' => 'application/json',
            ])->post(rtrim($fromUnit->api_url, '/') . "/employees/{$id}/mutate-out", [
                'to_unit_name' => $toUnit->name,
                'mutation_date' => $validated['mutation_date'],
                'sk_number' => $validated['sk_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (\Throwable $e) {
            Http::timeout(10)->withHeaders([
                'X-API-TOKEN' => $toUnit->api_token,
                'Accept' => 'application/json',
            ])->delete(rtrim($toUnit->api_url, '/') . "/employees/{$newEmployeeId}");

            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => "Gagal menonaktifkan pegawai di unit asal {$fromUnit->name} (perubahan di unit tujuan dibatalkan): " . $e->getMessage(),
            ]);
        }

        if (!$outResponse->successful()) {
            Http::timeout(10)->withHeaders([
                'X-API-TOKEN' => $toUnit->api_token,
                'Accept' => 'application/json',
            ])->delete(rtrim($toUnit->api_url, '/') . "/employees/{$newEmployeeId}");

            $errMsg = $outResponse->json('message') ?? "Gagal menonaktifkan pegawai di unit asal {$fromUnit->name}.";
            return redirect()->back()->withInput()->withErrors([
                'mutate_error' => $errMsg,
            ]);
        }

        // 4. Record mutation audit log & update central links / working shifts
        $fullDisplayName = trim(
            (!empty($sourceEmp['front_title']) ? trim($sourceEmp['front_title']) . ' ' : '')
            . ($sourceEmp['name'] ?? ($newEmp['raw_name'] ?? 'Pegawai'))
            . (!empty($sourceEmp['back_title']) ? ', ' . trim($sourceEmp['back_title']) : '')
        );

        DB::transaction(function () use ($fromUnit, $id, $toUnit, $newEmployeeId, $sourceEmp, $destEmpPayload, $validated, $fullDisplayName) {
            EmployeeMutation::create([
                'from_school_unit_id' => $fromUnit->id,
                'from_employee_id' => (int) $id,
                'to_school_unit_id' => $toUnit->id,
                'to_employee_id' => $newEmployeeId,
                'employee_name' => $fullDisplayName,
                'employee_niy' => $sourceEmp['niy'] ?? null,
                'employee_email' => $sourceEmp['email'] ?? null,
                'from_position' => $sourceEmp['position'] ?? null,
                'to_position' => $destEmpPayload['position'] ?? null,
                'from_employee_type_code' => $sourceEmp['employee_type_code'] ?? null,
                'to_employee_type_code' => $validated['employee_type_code'],
                'mutation_date' => $validated['mutation_date'],
                'sk_number' => $validated['sk_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'mutated_by' => auth()->id(),
            ]);

            // Update CentralEmployee leadership link if applicable
            CentralEmployee::where('linked_school_unit_id', $fromUnit->id)
                ->where('linked_employee_id', (int) $id)
                ->update([
                    'linked_school_unit_id' => $toUnit->id,
                    'linked_employee_id' => $newEmployeeId,
                    'position' => $destEmpPayload['position'] ?? null,
                    'additional_position' => $destEmpPayload['additional_position'] ?? null,
                ]);

            // Update HRD leadership portal user link if applicable
            User::where('linked_school_unit_id', $fromUnit->id)
                ->where('linked_employee_id', (int) $id)
                ->update([
                    'linked_school_unit_id' => $toUnit->id,
                    'linked_employee_id' => $newEmployeeId,
                ]);

            // Close open/future working shifts on the origin unit before mutation date
            $prevDay = Carbon::parse($validated['mutation_date'])->subDay()->toDateString();
            EmployeeWorkingShift::where('school_unit_id', $fromUnit->id)
                ->where('employee_id', (int) $id)
                ->where(function ($q) use ($validated) {
                    $q->whereNull('end_date')
                      ->orWhere('end_date', '>=', $validated['mutation_date']);
                })
                ->update(['end_date' => $prevDay]);

            // Assign working shift & bonus schema at destination unit if chosen
            if (!empty($validated['working_shift_id'])) {
                EmployeeWorkingShift::create([
                    'employee_id' => $newEmployeeId,
                    'school_unit_id' => $toUnit->id,
                    'working_shift_id' => (int) $validated['working_shift_id'],
                    'bonus_schema_id' => !empty($validated['bonus_schema_id']) ? (int) $validated['bonus_schema_id'] : null,
                    'start_date' => $validated['mutation_date'],
                    'end_date' => null,
                    'roster_name' => null,
                ]);
            }

            // Preserve attendance method permissions across unit mutation
            $originAttSetting = EmployeeAttendanceSetting::where('school_unit_id', $fromUnit->id)
                ->where('employee_id', (int) $id)
                ->first();
            if ($originAttSetting) {
                EmployeeAttendanceSetting::syncForEmployee(
                    $toUnit->id,
                    $newEmployeeId,
                    (bool) $originAttSetting->allow_machine_attendance,
                    (bool) $originAttSetting->allow_app_attendance,
                    (bool) $originAttSetting->allow_app_checkin,
                    (bool) $originAttSetting->allow_app_checkout
                );
            }
        });

        $this->forgetEmployeeCaches();

        try {
            $shiftSyncCtrl = app(EmployeeWorkingShiftController::class);
            $shiftSyncCtrl->syncSchedulesToUnit($fromUnit->id);
            $shiftSyncCtrl->syncSchedulesToUnit($toUnit->id);
        } catch (\Throwable $e) {
            Log::warning('Auto syncSchedulesToUnit after mutation failed: ' . $e->getMessage());
        }

        return redirect()->route('employees.index')
            ->with('success', "Mutasi berhasil: {$fullDisplayName} dipindahkan dari Unit {$fromUnit->name} ke Unit {$toUnit->name}.");
    }

    protected function forgetEmployeeCaches(): void
    {
        Cache::forget('sd_employees_all');
        Cache::forget('hrd_employees_all');
    }
}




