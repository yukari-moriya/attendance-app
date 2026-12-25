<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsAllOwnAttendanceRecords(): void
    {
        $user = User::factory()->create();
        foreach (['2026-12-01', '2026-12-02'] as $workedOn) {
            $attendanceRecord = $this->createAttendanceRecord($user, $workedOn);
            BreakTime::factory()->for($attendanceRecord)->create();
        }
        $this->createAttendanceRecord(User::factory()->create(), '2026-12-03', [
            'clock_in_at' => '10:00:00',
            'clock_out_at' => '19:00:00',
        ]);

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertSeeInOrder([
            '12/01(火)', '09:00', '18:00', '1:00', '8:00',
            '12/02(水)', '09:00', '18:00', '1:00', '8:00',
            '12/03(木)',
        ]);
        $response->assertDontSee('10:00');
        $response->assertDontSee('19:00');
    }

    public function testShowsCurrentMonth(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/attendance/list');

        $response->assertSee('2026/12');
    }

    public function testShowsPreviousMonth(): void
    {
        $user = User::factory()->create();
        $this->createAttendanceRecord($user, '2026-11-16');

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertSee('?date=2026-11', false);

        $response = $this->get('/attendance/list?date=2026-11');

        $response->assertSee('2026/11');
        $response->assertSeeInOrder(['11/16(月)', '09:00', '11/17(火)']);
    }

    public function testShowsNextMonth(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/attendance/list');

        $response->assertSee('?date=2027-01', false);

        $response = $this->get('/attendance/list?date=2027-01');

        $response->assertSee('2027/01');
        $response->assertSeeInOrder(['01/01(金)', '01/31(日)']);
    }

    public function testOpensAttendanceDetailFromDetailLink(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = $this->createAttendanceRecord($user, '2026-12-16');
        $detailUrl = '/attendance/'.$attendanceRecord->id;

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertSee($detailUrl.'"', false);

        $response = $this->followingRedirects()->get($detailUrl);

        $response->assertSee('12月16日');
    }

    private function createAttendanceRecord(User $user, string $workedOn, array $attributes = []): AttendanceRecord
    {
        return AttendanceRecord::factory()->for($user)->create(['worked_on' => $workedOn] + $attributes);
    }
}
