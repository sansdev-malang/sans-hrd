<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\HolidayAdjustment;
use App\Models\SchoolUnit;
use App\Models\User;
use App\Models\WorkingShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HolidayAndMobileWorkingShiftTest extends TestCase
{
    use RefreshDatabase;

    public function test_holiday_table_shows_calendar_and_merged_reschedule_dates_on_desktop_and_mobile(): void
    {
        Http::fake(['*' => Http::response(['success' => true], 200)]);

        $user = User::factory()->create(['role' => 'super_admin']);
        $paud = SchoolUnit::create(['name' => 'PAUD', 'code' => 'PAUD', 'is_active' => true, 'is_internal' => false, 'api_url' => 'http://paud.test/api', 'api_token' => 't1']);
        $sd = SchoolUnit::create(['name' => 'SD', 'code' => 'SD', 'is_active' => true, 'is_internal' => false, 'api_url' => 'http://sd.test/api', 'api_token' => 't2']);

        $isra = Holiday::create([
            'name' => "Isra' miraj",
            'original_date' => '2027-01-05',
            'is_global' => true,
        ]);

        // Simulate duplicate adjustment rows for same unit/date (must deduplicate and collapse to Semua Unit)
        HolidayAdjustment::create(['holiday_id' => $isra->id, 'original_date' => '2027-01-05', 'adjusted_date' => '2027-01-04', 'school_unit_id' => $paud->id]);
        HolidayAdjustment::create(['holiday_id' => $isra->id, 'original_date' => '2027-01-05', 'adjusted_date' => '2027-01-04', 'school_unit_id' => $sd->id]);
        HolidayAdjustment::create(['holiday_id' => $isra->id, 'original_date' => '2027-01-05', 'adjusted_date' => '2027-01-04', 'school_unit_id' => $sd->id]);

        // Two-day consecutive holiday moved to 2 consecutive dates for SD only
        $n1 = Holiday::create(['name' => 'Cuti Natal', 'original_date' => '2026-12-24', 'is_global' => true]);
        $n2 = Holiday::create(['name' => 'Cuti Natal', 'original_date' => '2026-12-25', 'is_global' => true]);
        HolidayAdjustment::create(['holiday_id' => $n1->id, 'original_date' => '2026-12-24', 'adjusted_date' => '2026-12-28', 'school_unit_id' => $sd->id, 'reason' => 'Digeser']);
        HolidayAdjustment::create(['holiday_id' => $n2->id, 'original_date' => '2026-12-25', 'adjusted_date' => '2026-12-29', 'school_unit_id' => $sd->id, 'reason' => 'Digeser']);

        $desktop = $this->actingAs($user)->get(route('holidays.index', ['tab' => 'standard', 'ui' => 'desktop']));
        $desktop->assertOk();
        $desktop->assertSee('Tanggal Libur Kalender');
        $desktop->assertSee('Perpindahan Libur');
        $desktop->assertSee('05 Jan 2027');
        $desktop->assertSee('04 Jan 2027');
        $desktop->assertSee('24 Dec 2026');
        $desktop->assertSee('25 Dec 2026');
        $desktop->assertSee('28 Dec 2026');
        $desktop->assertSee('29 Dec 2026');
        $desktop->assertSee('Semua Unit');

        $mobile = $this->actingAs($user)->get(route('holidays.index', ['ui' => 'mobile']));
        $mobile->assertOk();
        $mobile->assertSee('Tanggal Kalender');
        $mobile->assertSee('Perpindahan Libur');
        $mobile->assertSee('04 Jan 2027');
        $mobile->assertSee('28 Dec 2026');
    }

    public function test_mobile_working_shifts_renders_crud_and_supports_create_update_toggle_delete(): void
    {
        Http::fake(['*' => Http::response(['success' => true], 200)]);

        $user = User::factory()->create(['role' => 'super_admin']);
        $unit = SchoolUnit::create(['name' => 'SD', 'code' => 'SD', 'is_active' => true, 'is_internal' => false, 'api_url' => 'http://sd.test/api', 'api_token' => 't2']);

        $daysPayload = [];
        for ($i = 0; $i < 7; $i++) {
            $isOff = $i === 0 || $i === 6;
            $daysPayload[$i] = [
                'is_off' => $isOff ? '1' : '0',
                'start_time' => $isOff ? null : '06:45',
                'end_time' => $isOff ? null : '15:30',
            ];
        }

        // Create
        $this->actingAs($user)->post(route('working-shifts.store'), [
            'school_unit_id' => $unit->id,
            'name' => 'GPK Mobile Test',
            'code' => 'gpk_mobile_test',
            'short_code' => 'GPKM',
            'is_active' => '1',
            'days' => $daysPayload,
        ])->assertRedirect(route('working-shifts.index'));

        $shift = WorkingShift::where('code', 'gpk_mobile_test')->firstOrFail();

        // Mobile view shows CRUD actions
        $mobile = $this->actingAs($user)->get(route('working-shifts.index', ['ui' => 'mobile']));
        $mobile->assertOk();
        $mobile->assertSee('GPK Mobile Test');
        $mobile->assertSee('Tambah');
        $mobile->assertSee('openEdit');
        $mobile->assertSee('Arsipkan');
        $mobile->assertSee(route('working-shifts.destroy', $shift));

        // Update
        $daysPayload[6] = ['is_off' => '0', 'start_time' => '06:45', 'end_time' => '12:00'];
        $this->actingAs($user)->put(route('working-shifts.update', $shift), [
            'school_unit_id' => $unit->id,
            'name' => 'GPK Mobile Edited',
            'short_code' => 'GPKE',
            'is_active' => '1',
            'days' => $daysPayload,
        ])->assertRedirect();

        $this->assertSame('GPK Mobile Edited', $shift->fresh()->name);
        $sat = $shift->fresh()->details()->where('day_of_week', 6)->firstOrFail();
        $this->assertFalse((bool) $sat->is_off);
        $this->assertTrue(str_starts_with((string) $sat->start_time, '06:45'));

        // Toggle & Delete
        $this->actingAs($user)->patch(route('working-shifts.toggle-active', $shift))->assertRedirect();
        $this->assertFalse($shift->fresh()->is_active);

        $this->actingAs($user)->delete(route('working-shifts.destroy', $shift))->assertRedirect();
        $this->assertDatabaseMissing('working_shifts', ['id' => $shift->id]);
    }
}
