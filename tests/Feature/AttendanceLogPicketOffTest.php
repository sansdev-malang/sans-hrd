<?php

namespace Tests\Feature;

use App\Models\CentralEmployee;
use App\Models\CentralPicketArea;
use App\Models\CentralPicketSchedule;
use App\Models\EmployeeWorkingShift;
use App\Models\Holiday;
use App\Models\SchoolUnit;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkingShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class AttendanceLogPicketOffTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_off_batch_and_holiday_stay_off_even_when_employee_has_routine_picket(): void
    {
        $unit = $this->seedFixture();
        $hrd = User::factory()->create(['role' => 'hrd']);

        // Hit /attendance-logs matrix endpoint for cutoff period containing Dec 16-18, 2026
        $response = $this->actingAs($hrd)->get(route('attendance-logs.index', [
            'month' => '2026-12',
            'unit_id' => $unit->id,
            'search' => 'GPK Test Piket',
        ]));

        $response->assertOk();

        /** @var LengthAwarePaginator $paginated */
        $paginated = $response->viewData('paginatedReports');
        $reports = $paginated->items();
        $this->assertCount(1, $reports);

        $this->assertMatrixDailyDetails($reports[0]['daily_details']);
    }

    public function test_api_matrix_and_percentage_reports_keep_off_and_holiday_even_with_routine_picket(): void
    {
        $unit = $this->seedFixture();
        $unit->update(['api_token' => 'test-unit-token', 'is_active' => true]);

        $matrixResponse = $this->withHeader('X-API-TOKEN', 'test-unit-token')->getJson('/api/attendance-matrix?' . http_build_query([
            'month' => '2026-12',
            'unit_id' => $unit->id,
            'school_unit_id' => $unit->id,
        ]));

        $matrixResponse->assertOk()->assertJsonPath('success', true);
        $matrixData = $matrixResponse->json('data');
        $this->assertCount(1, $matrixData);
        $this->assertMatrixDailyDetails($matrixData[0]['daily_details']);

        $pctResponse = $this->withHeader('X-API-TOKEN', 'test-unit-token')->getJson('/api/attendance-percentage-reports?' . http_build_query([
            'month' => '2026-12',
            'unit_id' => $unit->id,
            'school_unit_id' => $unit->id,
        ]));

        $pctResponse->assertOk();
        $pctReports = $pctResponse->json('reports') ?? $pctResponse->json('data.reports') ?? [];
        $this->assertCount(1, $pctReports);

        $detailsByDate = collect($pctReports[0]['day_details'])->keyBy('date_str');

        // 2026-12-16 (Wednesday): regular workday -> Alpa
        $this->assertSame('Alpa', $detailsByDate['2026-12-16']['status']);
        $this->assertFalse($detailsByDate['2026-12-16']['is_picket']);

        // 2026-12-17 (Thursday): Holiday despite routine Thursday picket -> Libur
        $this->assertSame('Libur', $detailsByDate['2026-12-17']['status']);

        // 2026-12-18 (Friday): Batch OFF despite routine Friday picket -> Libur, not Alpa
        $this->assertSame('Libur', $detailsByDate['2026-12-18']['status']);
        $this->assertFalse($detailsByDate['2026-12-18']['is_picket']);

        // 2026-12-11 (Friday previous week): Regular Friday workday with routine picket -> Alpa & is_picket true
        $this->assertSame('Alpa', $detailsByDate['2026-12-11']['status']);
        $this->assertTrue($detailsByDate['2026-12-11']['is_picket']);

        $bonusResponse = $this->withHeader('X-API-TOKEN', 'test-unit-token')->getJson('/api/bonus-reports?' . http_build_query([
            'month' => '2026-12',
            'unit_id' => $unit->id,
            'school_unit_id' => $unit->id,
        ]));

        $bonusResponse->assertOk()->assertJsonPath('success', true);
        $bonusData = $bonusResponse->json('data');
        $this->assertCount(1, $bonusData);
        $this->assertSame('Absent', $bonusData[0]['daily_details']['2026-12-16']['status']);
        $this->assertSame('Off', $bonusData[0]['daily_details']['2026-12-18']['status']);
        $this->assertFalse($bonusData[0]['daily_details']['2026-12-18']['is_picket']);
        $this->assertTrue($bonusData[0]['daily_details']['2026-12-11']['is_picket']);
    }

    private function seedFixture(): SchoolUnit
    {
        $unit = SchoolUnit::where('is_internal', true)->firstOrFail();

        $employee = CentralEmployee::create([
            'school_unit_id' => $unit->id,
            'name' => 'GPK Test Piket',
            'employee_type_code' => 'teacher',
            'gender' => 'Female',
            'subject_position' => 'GPK',
            'zkteco_uid' => '4501',
            'status' => 'Active',
        ]);

        // Permanent shift: Mon-Fri 07:00-15:00, Sat & Sun OFF
        $regularShift = WorkingShift::create([
            'school_unit_id' => $unit->id,
            'name' => 'Reguler 5 Hari',
            'code' => 'reg_5_hari',
            'short_code' => 'REG',
            'is_shift' => false,
            'is_active' => true,
        ]);

        foreach (range(0, 6) as $dow) {
            $isOff = in_array($dow, [0, 6], true);
            $regularShift->details()->create([
                'day_of_week' => $dow,
                'start_time' => $isOff ? null : '07:00:00',
                'end_time' => $isOff ? null : '15:00:00',
                'is_off' => $isOff,
            ]);
        }

        EmployeeWorkingShift::create([
            'employee_id' => $employee->id,
            'school_unit_id' => $unit->id,
            'working_shift_id' => $regularShift->id,
            'start_date' => '2026-12-01',
            'end_date' => null,
        ]);

        // Temporary OFF override for Friday 2026-12-18 (Friday is OFF, Saturday is work)
        $fridayOffShift = WorkingShift::create([
            'school_unit_id' => $unit->id,
            'name' => 'Khusus Libur Jumat Masuk Sabtu',
            'code' => 'khusus_jumat_off_sabtu_masuk',
            'short_code' => 'KJS',
            'is_shift' => false,
            'is_active' => true,
        ]);

        foreach (range(0, 6) as $dow) {
            $isOff = ($dow === 5 || $dow === 0);
            $fridayOffShift->details()->create([
                'day_of_week' => $dow,
                'start_time' => $isOff ? null : '07:00:00',
                'end_time' => $isOff ? null : '15:00:00',
                'is_off' => $isOff,
            ]);
        }

        EmployeeWorkingShift::create([
            'employee_id' => $employee->id,
            'school_unit_id' => $unit->id,
            'working_shift_id' => $fridayOffShift->id,
            'start_date' => '2026-12-18',
            'end_date' => '2026-12-18',
        ]);

        // Routine picket every Thursday (4) and Friday (5)
        Setting::set('picket_bonus_effective_date', '2026-12-01');
        $area = CentralPicketArea::create([
            'school_unit_id' => $unit->id,
            'name' => 'Gerbang Utama',
            'start_time' => '06:30:00',
            'end_time' => '07:00:00',
            'is_active' => true,
        ]);

        foreach ([4, 5] as $dow) {
            CentralPicketSchedule::create([
                'school_unit_id' => $unit->id,
                'central_picket_area_id' => $area->id,
                'day_of_week' => $dow,
                'central_employee_id' => $employee->id,
            ]);
        }

        // Official Holiday on Thursday 2026-12-17
        Holiday::create([
            'name' => 'Hari Libur Uji',
            'original_date' => '2026-12-17',
            'is_global' => true,
        ]);

        return $unit;
    }

    private function assertMatrixDailyDetails(array $daily): void
    {
        // 2026-12-16 (Wednesday): regular workday -> Alpa (A) since no scan
        $this->assertSame('Alpa', $daily['2026-12-16']['status']);
        $this->assertFalse($daily['2026-12-16']['is_picket']);

        // 2026-12-17 (Thursday): Holiday despite routine Thursday picket -> must be Libur (OFF), not Alpa
        $this->assertSame('Libur', $daily['2026-12-17']['status']);
        $this->assertFalse($daily['2026-12-17']['is_picket']);

        // 2026-12-18 (Friday): Batch temporary shift has Friday OFF despite routine Friday picket -> must be Off (OFF), not Alpa
        $this->assertSame('Off', $daily['2026-12-18']['status']);
        $this->assertFalse($daily['2026-12-18']['is_picket']);

        // 2026-12-11 (Friday previous week): Regular Friday workday WITH routine Friday picket -> Alpa with picket active
        $this->assertSame('Alpa', $daily['2026-12-11']['status']);
        $this->assertTrue($daily['2026-12-11']['is_picket']);
        $this->assertSame('06:30:00', $daily['2026-12-11']['picket_start']);
        $this->assertSame('06:30:00', $daily['2026-12-11']['shift_start']);
    }
}
