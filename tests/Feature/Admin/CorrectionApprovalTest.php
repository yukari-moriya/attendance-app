<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\CorrectionRequest;
use App\Models\CorrectionRequestBreak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorrectionApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsAllPendingRequests(): void
    {
        $admin = User::factory()->admin()->create();
        $this->createRequestsOfBothStatuses(User::factory()->create(), '一般ユーザー');
        $this->createRequestsOfBothStatuses($admin, '管理者');

        $response = $this->actingAs($admin, 'admin')->get('/stamp_correction_request/list');

        [$pendingTab] = $this->splitCorrectionRequestTabs($response->getContent());
        $this->assertStringContainsString('一般ユーザーの承認待ちの申請', $pendingTab);
        $this->assertStringContainsString('管理者の承認待ちの申請', $pendingTab);
        $this->assertStringNotContainsString('承認済みの申請', $pendingTab);
    }

    public function testShowsAllApprovedRequests(): void
    {
        $admin = User::factory()->admin()->create();
        $this->createRequestsOfBothStatuses(User::factory()->create(), '一般ユーザー');
        $this->createRequestsOfBothStatuses($admin, '管理者');

        $response = $this->actingAs($admin, 'admin')->get('/stamp_correction_request/list');

        [, $approvedTab] = $this->splitCorrectionRequestTabs($response->getContent());
        $this->assertStringContainsString('一般ユーザーの承認済みの申請', $approvedTab);
        $this->assertStringContainsString('管理者の承認済みの申請', $approvedTab);
        $this->assertStringNotContainsString('承認待ちの申請', $approvedTab);
    }

    public function testShowsCorrectionRequestDetail(): void
    {
        $user = User::factory()->create();
        $correctionRequest = $this->createCorrectionRequest($this->createAttendanceRecordWithBreak($user));

        $response = $this->actingAs(User::factory()->admin()->create(), 'admin')
            ->get('/stamp_correction_request/approve/'.$correctionRequest->id);

        $response->assertSeeInOrder([$user->name, '12月16日', '10:00', '19:00', '13:00', '14:00', '電車遅延のため']);
    }

    public function testApprovesCorrectionRequest(): void
    {
        $attendanceRecord = $this->createAttendanceRecordWithBreak(User::factory()->create());
        $correctionRequest = $this->createCorrectionRequest($attendanceRecord);
        $url = '/stamp_correction_request/approve/'.$correctionRequest->id;

        $this->actingAs(User::factory()->admin()->create(), 'admin')->from($url)->post($url);

        $this->assertDatabaseHas('correction_requests', [
            'id' => $correctionRequest->id,
            'status' => CorrectionRequest::STATUS_APPROVED,
        ]);
        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_in_at' => '10:00:00',
            'clock_out_at' => '19:00:00',
            'comment' => '電車遅延のため',
        ]);
        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'started_at' => '13:00:00',
            'ended_at' => '14:00:00',
        ]);
        $this->assertDatabaseMissing('breaks', ['started_at' => '12:00:00']);
    }

    private function createRequestsOfBothStatuses(User $user, string $applicant): void
    {
        CorrectionRequest::factory()->create([
            'attendance_record_id' => AttendanceRecord::factory()->for($user)->create(['worked_on' => '2026-12-15'])->id,
            'comment' => $applicant.'の承認済みの申請',
            'status' => CorrectionRequest::STATUS_APPROVED,
        ]);
        CorrectionRequest::factory()->create([
            'attendance_record_id' => AttendanceRecord::factory()->for($user)->create()->id,
            'comment' => $applicant.'の承認待ちの申請',
        ]);
    }

    private function createAttendanceRecordWithBreak(User $user): AttendanceRecord
    {
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create();
        BreakTime::factory()->for($attendanceRecord)->create();

        return $attendanceRecord;
    }

    private function createCorrectionRequest(AttendanceRecord $attendanceRecord): CorrectionRequest
    {
        $correctionRequest = CorrectionRequest::factory()->for($attendanceRecord)->create([
            'clock_in_at' => '10:00:00',
            'clock_out_at' => '19:00:00',
        ]);
        CorrectionRequestBreak::factory()->for($correctionRequest)->create([
            'started_at' => '13:00:00',
            'ended_at' => '14:00:00',
        ]);

        return $correctionRequest;
    }
}
