<?php

namespace Tests\Unit;

use App\Models\Attendance;
use App\Models\Overtime;
use Carbon\Carbon;
use Tests\TestCase;

class DurationCalculationTest extends TestCase
{
    public function test_attendance_calculates_duration_label(): void
    {
        $attendance = new Attendance([
            'work_date' => Carbon::parse('2026-12-01'),
            'clock_in' => '08:15:00',
            'clock_out' => '17:45:00',
        ]);

        $this->assertSame(570, $attendance->duration_minutes);
        $this->assertSame('09 jam 30 menit', $attendance->duration_label);
    }

    public function test_overtime_splits_over_eight_hours_and_handles_midnight_cross(): void
    {
        $overtime = new Overtime([
            'overtime_date' => Carbon::parse('2026-12-01'),
            'started_at' => '08:00:00',
            'ended_at' => '18:00:00',
        ]);
        $this->assertSame('8 jam + 2 jam 0 menit', $overtime->duration_breakdown);

        $nightShift = new Overtime([
            'overtime_date' => Carbon::parse('2026-12-01'),
            'started_at' => '22:00:00',
            'ended_at' => '01:30:00',
        ]);
        $this->assertSame('3 jam 30 menit', $nightShift->duration_breakdown);
    }
}
