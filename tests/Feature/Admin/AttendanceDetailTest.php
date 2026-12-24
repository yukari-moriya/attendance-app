<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsSelectedAttendanceRecord(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create(['name' => '山田 太郎']));

        $response = $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/admin/attendance/'.$attendanceRecord->id);

        $response->assertSee('山田 太郎');
        $response->assertSeeInOrder(['2026年', '12月16日']);
        $response->assertSeeInOrder([
            'name="clock_in_at"', 'value="09:00"',
            'name="clock_out_at"', 'value="18:00"',
            'name="breaks[0][started_at]"', 'value="12:00"',
            'name="breaks[0][ended_at]"', 'value="13:00"',
        ], false);
    }

    public function testShowsErrorWhenClockInIsAfterClockOut(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitAttendanceDetail($attendanceRecord, ['clock_in_at' => '19:00']);

        $response->assertSessionHasErrors(['clock_out_at' => '出勤時間もしくは退勤時間が不適切な値です']);
    }

    public function testShowsErrorWhenBreakStartIsAfterClockOut(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitAttendanceDetail($attendanceRecord, [
            'breaks' => [['started_at' => '19:00', 'ended_at' => '19:30']],
        ]);

        $response->assertSessionHasErrors(['breaks.0.started_at' => '休憩時間が不適切な値です']);
    }

    public function testShowsErrorWhenBreakEndIsAfterClockOut(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitAttendanceDetail($attendanceRecord, [
            'breaks' => [['started_at' => '17:00', 'ended_at' => '19:00']],
        ]);

        $response->assertSessionHasErrors(['breaks.0.ended_at' => '休憩時間もしくは退勤時間が不適切な値です']);
    }

    public function testShowsErrorWhenCommentIsEmpty(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitAttendanceDetail($attendanceRecord, ['comment' => '']);

        $response->assertSessionHasErrors(['comment' => '備考を記入してください']);
    }

    private function createAttendanceRecordWithBreak(User $user): AttendanceRecord
    {
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create(['worked_on' => '2026-12-16']);
        BreakTime::factory()->for($attendanceRecord)->create();

        return $attendanceRecord;
    }

    private function submitAttendanceDetail(AttendanceRecord $attendanceRecord, array $input = []): TestResponse
    {
        $url = '/admin/attendance/'.$attendanceRecord->id;

        return $this->actingAs(User::factory()->admin()->create(), 'admin')->from($url)->post($url, array_merge([
            'clock_in_at' => '09:00',
            'clock_out_at' => '18:00',
            'breaks' => [['started_at' => '12:00', 'ended_at' => '13:00']],
            'comment' => '電車遅延のため',
        ], $input));
    }
}
