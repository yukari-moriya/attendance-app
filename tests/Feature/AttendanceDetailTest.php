<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsUserName(): void
    {
        $user = User::factory()->create(['name' => '山田 太郎']);
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->actingAs($user)->get('/attendance/detail/'.$attendanceRecord->id);

        $response->assertSee('山田 太郎');
    }

    public function testShowsSelectedDate(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->actingAs($user)->get('/attendance/detail/'.$attendanceRecord->id);

        $response->assertSeeInOrder(['2026年', '12月16日']);
    }

    public function testShowsClockInAndClockOutTimes(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->actingAs($user)->get('/attendance/detail/'.$attendanceRecord->id);

        $response->assertSeeInOrder([
            'name="clock_in_at" value="09:00"',
            'name="clock_out_at" value="18:00"',
        ], false);
    }

    public function testShowsBreakTimes(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->actingAs($user)->get('/attendance/detail/'.$attendanceRecord->id);

        $response->assertSeeInOrder([
            'name="breaks[0][started_at]" value="12:00"',
            'name="breaks[0][ended_at]" value="13:00"',
        ], false);
    }

    public function testForbidsOpeningOtherUsersAttendanceDetail(): void
    {
        $attendanceRecord = AttendanceRecord::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get('/attendance/detail/'.$attendanceRecord->id);

        $response->assertForbidden();
    }

    public function testForbidsAdminOnUserSideOpeningOtherUsersAttendanceDetail(): void
    {
        $attendanceRecord = AttendanceRecord::factory()->create();

        $response = $this->actingAs(User::factory()->admin()->create(), 'web')->get('/attendance/detail/'.$attendanceRecord->id);

        $response->assertForbidden();
    }

    private function createAttendanceRecordWithBreak(User $user): AttendanceRecord
    {
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create();
        BreakTime::factory()->for($attendanceRecord)->create();

        return $attendanceRecord;
    }
}
