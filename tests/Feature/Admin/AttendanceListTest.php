<?php

namespace Tests\Feature\Admin;

use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsAllUsersAttendanceOfTheDay(): void
    {
        $userA = User::factory()->create(['name' => '山田 太郎']);
        $userB = User::factory()->create(['name' => '佐藤 花子']);
        $admin = User::factory()->admin()->create(['name' => '鈴木 一郎']);
        User::factory()->create(['name' => '田中 次郎']);
        BreakTime::factory()->for($this->createAttendanceRecord($userA))->create();
        $this->createAttendanceRecord($userB, '2026-12-16', [
            'clock_in_at' => '10:00:00',
            'clock_out_at' => '19:00:00',
        ]);
        $this->createAttendanceRecord($admin);

        $response = $this->actingAs($admin, 'admin')->get('/admin/attendance/list');

        $response->assertSeeInOrder([
            '山田 太郎', '09:00', '18:00', '1:00', '8:00',
            '佐藤 花子', '10:00', '19:00', '0:00', '9:00',
            '鈴木 一郎', '09:00', '18:00', '0:00', '9:00',
        ]);
        $response->assertDontSee('田中 次郎');
    }

    public function testShowsToday(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/admin/attendance/list');

        $response->assertSee('2026年12月16日の勤怠');
        $response->assertSee('2026/12/16');
    }

    public function testShowsPreviousDay(): void
    {
        $this->createAttendanceRecord(User::factory()->create(['name' => '山田 太郎']), '2026-12-15');

        $response = $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/admin/attendance/list');

        $response->assertSee('?date=2026-12-15', false);

        $response = $this->get('/admin/attendance/list?date=2026-12-15');

        $response->assertSee('2026/12/15');
        $response->assertSeeInOrder(['山田 太郎', '09:00']);
    }

    public function testShowsNextDay(): void
    {
        $this->createAttendanceRecord(User::factory()->create(['name' => '山田 太郎']), '2026-12-17');

        $response = $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/admin/attendance/list');

        $response->assertSee('?date=2026-12-17', false);

        $response = $this->get('/admin/attendance/list?date=2026-12-17');

        $response->assertSee('2026/12/17');
        $response->assertSeeInOrder(['山田 太郎', '09:00']);
    }

    private function createAttendanceRecord(User $user, string $workedOn = '2026-12-16', array $attributes = []): AttendanceRecord
    {
        return AttendanceRecord::factory()->for($user)->create(['worked_on' => $workedOn] + $attributes);
    }
}
