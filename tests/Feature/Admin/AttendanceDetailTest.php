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
            'name="new_clock_in"', 'value="09:00"',
            'name="new_clock_out"', 'value="18:00"',
            'name="new_break_in[0]"', 'value="12:00"',
            'name="new_break_out[0]"', 'value="13:00"',
        ], false);
    }

    public function testShowsErrorWhenClockInIsAfterClockOut(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitAttendanceDetail($attendanceRecord, ['new_clock_in' => '19:00']);

        $response->assertSessionHasErrors(['new_clock_out' => '出勤時間もしくは退勤時間が不適切な値です']);
    }

    public function testShowsErrorWhenBreakStartIsAfterClockOut(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitAttendanceDetail($attendanceRecord, [
            'new_break_in' => ['19:00'],
            'new_break_out' => ['19:30'],
        ]);

        $response->assertSessionHasErrors(['new_break_in.0' => '休憩時間が不適切な値です']);
    }

    public function testShowsErrorWhenBreakEndIsAfterClockOut(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitAttendanceDetail($attendanceRecord, [
            'new_break_in' => ['17:00'],
            'new_break_out' => ['19:00'],
        ]);

        $response->assertSessionHasErrors(['new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です']);
    }

    public function testShowsErrorWhenCommentIsEmpty(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitAttendanceDetail($attendanceRecord, ['comment' => '']);

        $response->assertSessionHasErrors(['comment' => '備考を記入してください']);
    }

    public function testKeepsInputAfterError(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $this->submitAttendanceDetail($attendanceRecord, [
            'new_clock_in' => '10:00',
            'new_break_in' => ['12:00', ''],
            'new_break_out' => ['13:00', ''],
            'comment' => '',
        ]);
        $response = $this->get('/admin/attendance/'.$attendanceRecord->id);

        $response->assertSeeInOrder([
            'name="new_clock_in"', 'value="10:00"',
            'name="new_break_in[0]"', 'value="12:00"',
            'name="new_break_in[1]"', 'value=""',
        ], false);
        $response->assertDontSee('name="new_break_in[2]"', false);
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
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['13:00'],
            'comment' => '電車遅延のため',
        ], $input));
    }
}
