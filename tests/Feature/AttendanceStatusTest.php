<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceStatusTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsOffDutyStatus(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('勤務外');
    }

    public function testShowsWorkingStatus(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create(['clock_out_at' => null]);

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('出勤中');
    }

    public function testShowsOnBreakStatus(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create(['clock_out_at' => null]);
        BreakTime::factory()->for($attendanceRecord)->create(['ended_at' => null]);

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('休憩中');
    }

    public function testShowsClockedOutStatus(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('退勤済');
    }
}
