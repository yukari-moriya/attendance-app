<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\CorrectionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CorrectionRequestTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsErrorWhenClockInIsAfterClockOut(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->submitCorrectionRequest($user, $attendanceRecord, ['new_clock_in' => '19:00']);

        $response->assertSessionHasErrors(['new_clock_out' => '出勤時間もしくは退勤時間が不適切な値です']);
    }

    public function testShowsErrorWhenBreakStartIsAfterClockOut(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->submitCorrectionRequest($user, $attendanceRecord, [
            'new_break_in' => ['19:00'],
            'new_break_out' => ['19:30'],
        ]);

        $response->assertSessionHasErrors(['new_break_in.0' => '休憩時間が不適切な値です']);
    }

    public function testShowsErrorWhenBreakEndIsAfterClockOut(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->submitCorrectionRequest($user, $attendanceRecord, [
            'new_break_in' => ['17:00'],
            'new_break_out' => ['19:00'],
        ]);

        $response->assertSessionHasErrors(['new_break_out.0' => '休憩時間もしくは退勤時間が不適切な値です']);
    }

    public function testShowsErrorWhenCommentIsEmpty(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->submitCorrectionRequest($user, $attendanceRecord, ['comment' => '']);

        $response->assertSessionHasErrors(['comment' => '備考を記入してください']);
    }

    public function testCreatesCorrectionRequest(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $this->submitCorrectionRequest($user, $attendanceRecord, ['new_clock_in' => '10:00']);

        $this->assertDatabaseHas('correction_requests', [
            'attendance_record_id' => $attendanceRecord->id,
            'status' => CorrectionRequest::STATUS_PENDING,
        ]);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->get('/stamp_correction_request/approve/'.CorrectionRequest::sole()->id)
            ->assertSee('10:00')
            ->assertSee('電車遅延のため');
        $this->get('/stamp_correction_request/list')
            ->assertSee($user->name)
            ->assertSee('電車遅延のため');
    }

    public function testShowsAllOwnPendingRequests(): void
    {
        $user = User::factory()->create();
        $otherAttendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());
        CorrectionRequest::factory()->create([
            'attendance_record_id' => $otherAttendanceRecord->id,
            'comment' => 'ほかのユーザーの申請',
        ]);
        $this->submitCorrectionRequest($user, $this->createAttendanceRecordWithBreak($user, '2026-12-15'), ['comment' => '電車遅延のため']);
        $this->submitCorrectionRequest($user, $this->createAttendanceRecordWithBreak($user, '2026-12-16'), ['comment' => '体調不良のため']);

        $response = $this->actingAs($user)->get('/stamp_correction_request/list');

        [$pendingTab, $approvedTab] = $this->splitCorrectionRequestTabs($response->getContent());
        $this->assertStringContainsString('電車遅延のため', $pendingTab);
        $this->assertStringContainsString('体調不良のため', $pendingTab);
        $this->assertStringNotContainsString('ほかのユーザーの申請', $pendingTab);
        $this->assertStringNotContainsString('電車遅延のため', $approvedTab);
        $this->assertStringNotContainsString('体調不良のため', $approvedTab);
    }

    public function testShowsAllApprovedRequests(): void
    {
        $user = User::factory()->create();
        $this->submitCorrectionRequest($user, $this->createAttendanceRecordWithBreak($user, '2026-12-15'), ['comment' => '電車遅延のため']);
        $this->submitCorrectionRequest($user, $this->createAttendanceRecordWithBreak($user, '2026-12-16'), ['comment' => '体調不良のため']);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        foreach (CorrectionRequest::all() as $correctionRequest) {
            $this->post('/stamp_correction_request/approve/'.$correctionRequest->id);
        }
        // admin のログインが残っていると、申請一覧が管理者の画面になる
        Auth::forgetGuards();

        $response = $this->actingAs($user)->get('/stamp_correction_request/list');

        [$pendingTab, $approvedTab] = $this->splitCorrectionRequestTabs($response->getContent());
        $this->assertStringContainsString('電車遅延のため', $approvedTab);
        $this->assertStringContainsString('体調不良のため', $approvedTab);
        $this->assertStringNotContainsString('電車遅延のため', $pendingTab);
        $this->assertStringNotContainsString('体調不良のため', $pendingTab);
    }

    public function testOpensAttendanceDetailFromRequestList(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);
        $this->submitCorrectionRequest($user, $attendanceRecord);
        $detailUrl = '/application/'.CorrectionRequest::sole()->id;

        $this->actingAs($user)->get('/stamp_correction_request/list')->assertSee($detailUrl.'"', false);
        $response = $this->actingAs($user)->followingRedirects()->get($detailUrl);

        $response->assertSee('承認待ちのため修正できません');
    }

    public function testForbidsRequestingCorrectionOfOtherUsersAttendanceRecord(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());

        $response = $this->submitCorrectionRequest(User::factory()->create(), $attendanceRecord, ['comment' => '']);

        $response->assertForbidden();
        $this->assertDatabaseCount('correction_requests', 0);
    }

    public function testShowsErrorWhenOnlyClockInIsEmpty(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->submitCorrectionRequest($user, $attendanceRecord, ['new_clock_in' => '']);

        $response->assertSessionHasErrors(['new_clock_in' => '出勤時間が不適切な値です']);
        $response->assertSessionDoesntHaveErrors('new_clock_out');
    }

    public function testShowsErrorWhenOnlyClockOutIsEmpty(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->submitCorrectionRequest($user, $attendanceRecord, ['new_clock_out' => '']);

        $response->assertSessionHasErrors(['new_clock_out' => '退勤時間が不適切な値です']);
        $response->assertSessionDoesntHaveErrors('new_clock_in');
    }

    public function testShowsErrorWhenBreaksOverlap(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->submitCorrectionRequest($user, $attendanceRecord, [
            'new_break_in' => ['14:00', '12:00', '12:30'],
            'new_break_out' => ['14:10', '15:00', '12:45'],
        ]);

        $response->assertSessionHasErrors([
            'new_break_in.0' => '休憩時間が不適切な値です',
            'new_break_in.2' => '休憩時間が不適切な値です',
        ]);
        $response->assertSessionDoesntHaveErrors('new_break_in.1');
    }

    public function testAllowsBackToBackBreaks(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $response = $this->submitCorrectionRequest($user, $attendanceRecord, [
            'new_break_in' => ['12:00', '13:00'],
            'new_break_out' => ['13:00', '13:15'],
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('correction_requests', [
            'attendance_record_id' => $attendanceRecord->id,
            'status' => CorrectionRequest::STATUS_PENDING,
        ]);
    }

    public function testKeepsInputAfterError(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecordWithBreak($user);

        $this->submitCorrectionRequest($user, $attendanceRecord, [
            'new_clock_in' => '10:00',
            'new_break_in' => ['12:00', ''],
            'new_break_out' => ['13:00', ''],
            'comment' => '',
        ]);
        $response = $this->get('/attendance/detail/'.$attendanceRecord->id);

        $response->assertSeeInOrder([
            'name="new_clock_in"', 'value="10:00"',
            'name="new_break_in[0]"', 'value="12:00"',
            'name="new_break_in[1]"', 'value=""',
        ], false);
        $response->assertDontSee('name="new_break_in[2]"', false);
    }

    private function createAttendanceRecordWithBreak(User $user, string $workedOn = '2026-12-16'): AttendanceRecord
    {
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create(['worked_on' => $workedOn]);
        BreakTime::factory()->for($attendanceRecord)->create();

        return $attendanceRecord;
    }

    private function submitCorrectionRequest(User $user, AttendanceRecord $attendanceRecord, array $input = []): TestResponse
    {
        $url = '/attendance/detail/'.$attendanceRecord->id;

        return $this->actingAs($user)->from($url)->post($url, array_merge([
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['13:00'],
            'comment' => '電車遅延のため',
        ], $input));
    }
}
