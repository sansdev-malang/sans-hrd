<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\CentralEmployee;
use App\Models\CentralEmployeeDiploma;
use App\Models\LeaveRequest;
use App\Models\SchoolUnit;
use App\Models\Setting;
use App\Models\User;
use App\Support\AttendanceEmployeeHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PimpinanAndDiplomaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pimpinan_internal_unit_exists_and_generates_uid_4001_plus(): void
    {
        $pimpinanUnit = SchoolUnit::where('is_internal', true)->first();
        $this->assertNotNull($pimpinanUnit);
        $this->assertEquals('PIMPINAN', $pimpinanUnit->name);

        CentralEmployee::create([
            'school_unit_id' => $pimpinanUnit->id,
            'name' => 'Direktur Satu',
            'employee_type_code' => 'management',
            'gender' => 'Male',
            'zkteco_uid' => '4001',
            'status' => 'Active',
        ]);

        $hrd = User::factory()->create(['role' => 'hrd']);

        $this->actingAs($hrd)
            ->getJson(route('employees.generate-uid', $pimpinanUnit->id))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'next_uid' => 4002,
            ]);
    }

    public function test_hrd_can_create_central_and_linked_employee_without_attendance_double_counting(): void
    {
        $pimpinanUnit = SchoolUnit::where('is_internal', true)->firstOrFail();
        $sdUnit = SchoolUnit::create([
            'name' => 'SD Unit',
            'code' => 'sd',
            'api_url' => 'http://sd.test/api/v1/hrd',
            'api_token' => 'sd_token',
            'is_active' => true,
            'is_internal' => false,
        ]);

        Http::fake([
            'http://sd.test/api/v1/hrd/employees*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 77,
                        'name' => 'Kepala Sekolah SD',
                        'raw_name' => 'Kepala Sekolah SD',
                        'email' => 'kepsek.sd@example.com',
                        'gender' => 'Male',
                        'position' => 'Kepala Sekolah',
                        'zkteco_uid' => '1007',
                        'status' => 'Active',
                        'employee_type' => ['code' => 'management', 'name' => 'Manajemen'],
                    ],
                ],
            ]),
        ]);

        $hrd = User::factory()->create(['role' => 'hrd']);

        // Create central director
        $this->actingAs($hrd)->post(route('employees.store'), [
            'school_unit_id' => $pimpinanUnit->id,
            'pimpinan_mode' => 'central',
            'employee_type_code' => 'management',
            'name' => 'Direktur Yayasan',
            'email' => 'direktur@example.com',
            'gender' => 'Male',
            'zkteco_uid' => '4001',
            'status' => 'Active',
        ])->assertRedirect(route('employees.index'));

        // Link Kepsek SD into PIMPINAN
        $this->actingAs($hrd)->post(route('employees.store'), [
            'school_unit_id' => $pimpinanUnit->id,
            'pimpinan_mode' => 'linked',
            'linked_school_unit_id' => $sdUnit->id,
            'linked_employee_id' => 77,
            'position' => 'Kepala Sekolah SD',
            'status' => 'Active',
        ])->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('central_employees', [
            'school_unit_id' => $pimpinanUnit->id,
            'name' => 'Direktur Yayasan',
            'linked_employee_id' => null,
        ]);

        $this->assertDatabaseHas('central_employees', [
            'school_unit_id' => $pimpinanUnit->id,
            'linked_school_unit_id' => $sdUnit->id,
            'linked_employee_id' => 77,
        ]);

        $all = collect(app(\App\Services\SchoolUnitService::class)->getAllEmployees(true));

        // When viewing all units, linked unit employee is excluded to prevent double counting
        $allUnitsPrepared = AttendanceEmployeeHelper::prepareCollection($all, null);
        $this->assertCount(2, $allUnitsPrepared); // SD Kepsek (from SD) + Direktur Yayasan (from PIMPINAN)

        // When filtering explicitly to PIMPINAN, linked entry resolves target IDs back to SD unit
        $pimpinanOnly = $all->filter(fn ($e) => (int) ($e['unit_id'] ?? 0) === (int) $pimpinanUnit->id);
        $pimpinanPrepared = AttendanceEmployeeHelper::prepareCollection($pimpinanOnly, $pimpinanUnit->id);
        $this->assertCount(2, $pimpinanPrepared);
        $linkedItem = $pimpinanPrepared->firstWhere('linked_employee_id', 77);
        $this->assertEquals($sdUnit->id, $linkedItem['unit_id']);
        $this->assertEquals(77, $linkedItem['id']);
    }

    public function test_pimpinan_app_check_in_out_merges_with_machine_logs(): void
    {
        $pimpinanUnit = SchoolUnit::where('is_internal', true)->firstOrFail();
        $central = CentralEmployee::create([
            'school_unit_id' => $pimpinanUnit->id,
            'name' => 'Direktur Ops',
            'email' => 'ops@example.com',
            'employee_type_code' => 'management',
            'gender' => 'Male',
            'zkteco_uid' => '4005',
            'status' => 'Active',
        ]);

        $user = User::factory()->create([
            'role' => 'pimpinan',
            'central_employee_id' => $central->id,
        ]);

        $this->actingAs($user)->post(route('pimpinan.check-in-out'), [
            'check_type' => 'in',
            'notes' => 'Rapat yayasan pagi',
        ])->assertRedirect(route('pimpinan.dashboard'));

        $this->assertDatabaseHas('attendance_logs', [
            'uid' => '4005',
            'source' => 'app',
            'school_unit_id' => $pimpinanUnit->id,
            'employee_id' => $central->id,
            'check_type' => 'in',
            'notes' => 'Rapat yayasan pagi',
        ]);

        // Also simulate ZKTeco machine check-out later today
        AttendanceLog::create([
            'uid' => '4005',
            'source' => 'zkteco',
            'timestamp' => now('Asia/Jakarta')->format('Y-m-d 16:15:00'),
            'state' => 1,
            'type' => 1,
        ]);

        $prepared = AttendanceEmployeeHelper::prepareCollection(collect([$central->toHrdArray($pimpinanUnit)]), $pimpinanUnit->id);
        $mapped = AttendanceEmployeeHelper::mapTimestampArraysByEffectiveUid(
            $prepared,
            now('Asia/Jakarta')->startOfDay()->format('Y-m-d H:i:s'),
            now('Asia/Jakarta')->endOfDay()->format('Y-m-d H:i:s')
        );

        $this->assertArrayHasKey('4005', $mapped);
        $this->assertCount(2, $mapped['4005']);
    }

    public function test_pimpinan_leave_auto_approves_while_kepala_sekolah_requires_hrd_approval(): void
    {
        $pimpinanUnit = SchoolUnit::where('is_internal', true)->firstOrFail();

        $directorEmp = CentralEmployee::create([
            'school_unit_id' => $pimpinanUnit->id,
            'name' => 'Direktur Utama',
            'email' => 'dir@example.com',
            'employee_type_code' => 'management',
            'gender' => 'Male',
            'status' => 'Active',
        ]);
        $directorUser = User::factory()->create([
            'role' => 'pimpinan',
            'central_employee_id' => $directorEmp->id,
        ]);

        $managerEmp = CentralEmployee::create([
            'school_unit_id' => $pimpinanUnit->id,
            'name' => 'Manajer Keuangan',
            'email' => 'mgr@example.com',
            'employee_type_code' => 'management',
            'gender' => 'Female',
            'status' => 'Active',
        ]);
        $kepsekUser = User::factory()->create([
            'role' => 'kepala_sekolah',
            'central_employee_id' => $managerEmp->id,
        ]);

        // Top pimpinan -> Auto Approved
        $this->actingAs($directorUser)->post(route('pimpinan.leaves.store'), [
            'type' => 'Dinas',
            'start_date' => '2026-12-05',
            'end_date' => '2026-12-05',
            'reason' => 'Kunjungan Dinas',
        ])->assertRedirect(route('pimpinan.leaves'));

        $this->assertDatabaseHas('leave_requests', [
            'school_unit_id' => $pimpinanUnit->id,
            'employee_id' => $directorEmp->id,
            'status' => 'Approved',
        ]);

        // Kepala sekolah / manajemen -> Pending until HRD approves
        $this->actingAs($kepsekUser)->post(route('pimpinan.leaves.store'), [
            'type' => 'Cuti',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-11',
            'reason' => 'Keperluan keluarga',
        ])->assertRedirect(route('pimpinan.leaves'));

        $pendingLeave = LeaveRequest::where('employee_id', $managerEmp->id)->firstOrFail();
        $this->assertEquals('Pending', $pendingLeave->status);

        $hrd = User::factory()->create(['role' => 'hrd']);
        $this->actingAs($hrd)->post(route('leave-approvals.approve', $pendingLeave->id))
            ->assertRedirect();

        $this->assertEquals('Approved', $pendingLeave->fresh()->status);
    }

    public function test_diploma_upload_enforces_pdf_only_and_supports_hrd_download(): void
    {
        Storage::fake('public');

        $pimpinanUnit = SchoolUnit::where('is_internal', true)->firstOrFail();
        $central = CentralEmployee::create([
            'school_unit_id' => $pimpinanUnit->id,
            'name' => 'Direktur Pendidikan',
            'email' => 'pend@example.com',
            'employee_type_code' => 'management',
            'gender' => 'Male',
            'status' => 'Active',
        ]);
        $pimpinanUser = User::factory()->create([
            'role' => 'pimpinan',
            'central_employee_id' => $central->id,
        ]);
        $hrdUser = User::factory()->create(['role' => 'hrd']);

        // Reject PNG image
        $png = UploadedFile::fake()->image('ijazah.png');
        $this->actingAs($pimpinanUser)->post(route('pimpinan.diplomas.store'), [
            'level' => 's1',
            'file' => $png,
        ])->assertSessionHasErrors('file');

        // Accept PDF up to S3
        $pdf = UploadedFile::fake()->create('ijazah_s3.pdf', 200, 'application/pdf');
        $this->actingAs($pimpinanUser)->post(route('pimpinan.diplomas.store'), [
            'level' => 's3',
            'institution_name' => 'Universitas Negeri Malang',
            'graduation_year' => '2020',
            'file' => $pdf,
        ])->assertRedirect(route('pimpinan.profile'));

        $diploma = CentralEmployeeDiploma::where('central_employee_id', $central->id)->where('level', 's3')->firstOrFail();
        Storage::disk('public')->assertExists($diploma->file_path);

        // HRD can download it
        $this->actingAs($hrdUser)
            ->get(route('employees.diplomas.download', [$pimpinanUnit->id, $diploma->id]))
            ->assertOk();
    }

    public function test_hmac_sso_login_authenticates_leadership_and_rejects_invalid_signature(): void
    {
        $sdUnit = SchoolUnit::create([
            'name' => 'SD Unit',
            'code' => 'sd',
            'api_url' => 'http://sd.test/api/v1/hrd',
            'api_token' => 'sd_token',
            'is_active' => true,
            'is_internal' => false,
        ]);

        $secret = (string) Setting::get('sso_hrd_secret', env('SSO_HRD_SECRET_KEY', 'sans_hrd_leadership_sso_2026'));
        $payload = base64_encode(json_encode([
            'id' => 15,
            'name' => 'Kepala Sekolah SD',
            'email' => 'kepsek.sso@example.com',
            'employee_id' => 42,
            'role' => 'kepala_sekolah',
            'unit' => 'sd',
            'timestamp' => time(),
        ]));
        $sig = hash_hmac('sha256', $payload, $secret);

        // Invalid signature rejected
        $this->get('/sso/login?data=' . urlencode($payload) . '&signature=invalid')
            ->assertStatus(403);

        // Valid SSO signature logs in and redirects to Portal Pimpinan
        $this->get('/sso/login?data=' . urlencode($payload) . '&signature=' . urlencode($sig))
            ->assertRedirect(route('pimpinan.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'kepsek.sso@example.com',
            'role' => 'kepala_sekolah',
            'linked_school_unit_id' => $sdUnit->id,
            'linked_employee_id' => 42,
        ]);
    }

    public function test_auto_includes_unit_leadership_in_pimpinan_and_respects_soft_delete_unlink(): void
    {
        $pimpinanUnit = SchoolUnit::where('is_internal', true)->firstOrFail();
        $sdUnit = SchoolUnit::create([
            'name' => 'SD Unit',
            'code' => 'sd',
            'api_url' => 'http://sd.test/api/v1/hrd',
            'api_token' => 'sd_token',
            'is_active' => true,
            'is_internal' => false,
        ]);

        Http::fake([
            'http://sd.test/api/v1/hrd/employees*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'Kepala Sekolah SD',
                        'raw_name' => 'Kepala Sekolah SD',
                        'email' => 'kepsek@sd.test',
                        'gender' => 'Male',
                        'position' => 'Kepala Sekolah',
                        'zkteco_uid' => '1001',
                        'status' => 'Active',
                        'user_role' => 'kepala_sekolah',
                        'employee_type' => ['code' => 'management', 'name' => 'Manajemen'],
                    ],
                    [
                        'id' => 5,
                        'name' => 'Waka SD',
                        'raw_name' => 'Waka SD',
                        'email' => 'waka@sd.test',
                        'gender' => 'Female',
                        'position' => 'Waka',
                        'zkteco_uid' => '1005',
                        'status' => 'Active',
                        'user_role' => 'waka',
                        'employee_type' => ['code' => 'management', 'name' => 'Manajemen'],
                    ],
                    [
                        'id' => 123,
                        'name' => 'wawan',
                        'raw_name' => 'wawan',
                        'email' => 'wawan@sd.test',
                        'gender' => 'Male',
                        'position' => 'Tukang',
                        'additional_position' => 'Kepala Tukang',
                        'zkteco_uid' => '1123',
                        'status' => 'Active',
                        'user_role' => 'employee',
                        'employee_type' => ['code' => 'tkg', 'name' => 'Tukang'],
                    ],
                ],
            ]),
        ]);

        $hrd = User::factory()->create(['role' => 'hrd']);

        // Viewing Data Pegawai filtered by PIMPINAN auto-syncs & lists Kepsek + Waka, but excludes tkg/Kepala Tukang
        $response = $this->actingAs($hrd)->get(route('employees.index', ['unit' => $pimpinanUnit->id]));
        $response->assertOk();
        $listedNames = collect($response->viewData('employees')->items())->pluck('raw_name')->all();
        $this->assertContains('Kepala Sekolah SD', $listedNames);
        $this->assertContains('Waka SD', $listedNames);
        $this->assertNotContains('wawan', $listedNames);

        $this->assertDatabaseHas('central_employees', [
            'school_unit_id' => $pimpinanUnit->id,
            'linked_school_unit_id' => $sdUnit->id,
            'linked_employee_id' => 1,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseMissing('central_employees', [
            'linked_school_unit_id' => $sdUnit->id,
            'linked_employee_id' => 123,
        ]);

        // Unlinking (destroy) soft-deletes Waka from PIMPINAN so subsequent syncs do NOT re-add her
        $wakaLink = CentralEmployee::where('school_unit_id', $pimpinanUnit->id)
            ->where('linked_school_unit_id', $sdUnit->id)
            ->where('linked_employee_id', 5)
            ->firstOrFail();

        $this->actingAs($hrd)
            ->delete(route('employees.destroy', [$pimpinanUnit->id, $wakaLink->id]))
            ->assertRedirect();

        $this->assertSoftDeleted('central_employees', ['id' => $wakaLink->id]);

        $afterUnlink = $this->actingAs($hrd)->get(route('employees.index', ['unit' => $pimpinanUnit->id]));
        $afterUnlinkNames = collect($afterUnlink->viewData('employees')->items())->pluck('raw_name')->all();
        $this->assertContains('Kepala Sekolah SD', $afterUnlinkNames);
        $this->assertNotContains('Waka SD', $afterUnlinkNames);

        // Manually re-linking Waka restores the soft-deleted record cleanly
        $this->actingAs($hrd)->post(route('employees.store'), [
            'school_unit_id' => $pimpinanUnit->id,
            'pimpinan_mode' => 'linked',
            'linked_school_unit_id' => $sdUnit->id,
            'linked_employee_id' => 5,
            'status' => 'Active',
        ])->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('central_employees', [
            'id' => $wakaLink->id,
            'deleted_at' => null,
        ]);
    }
}
