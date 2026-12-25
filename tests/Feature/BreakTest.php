<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreakTest extends TestCase
{
    use RefreshDatabase;

    public function testStartBreakChangesStatusToOnBreak(): void
    {
        $user = $this->createWorkingUser();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('value="break_in"', false);

        $this->postStamp('break_in');
        $response = $this->get('/attendance');

        $response->assertSee('休憩中');
    }

    public function testShowsStartBreakButtonAfterBreak(): void
    {
        $this->actingAs($this->createWorkingUser());

        $this->postStamp('break_in');
        $this->postStamp('break_out');
        $response = $this->get('/attendance');

        $this->assertDatabaseHas('breaks', ['ended_at' => '09:00:00']);
        $response->assertSee('value="break_in"', false);
    }

    public function testEndBreakChangesStatusToWorking(): void
    {
        $this->actingAs($this->createWorkingUser());
        $this->postStamp('break_in');

        $response = $this->get('/attendance');

        $response->assertSee('value="break_out"', false);

        $this->postStamp('break_out');
        $response = $this->get('/attendance');

        $response->assertSee('出勤中');
    }

    public function testShowsEndBreakButtonOnSecondBreak(): void
    {
        $this->actingAs($this->createWorkingUser());

        $this->postStamp('break_in');
        $this->postStamp('break_out');
        $this->postStamp('break_in');
        $response = $this->get('/attendance');

        $response->assertSee('value="break_out"', false);
    }

    public function testShowsBreakTimeOnAttendanceList(): void
    {
        $this->actingAs($this->createWorkingUser());

        $this->travelTo(now()->setTime(12, 0));
        $this->postStamp('break_in');
        $this->travelTo(now()->setTime(13, 0));
        $this->postStamp('break_out');
        $response = $this->get('/attendance/list');

        $response->assertSeeInOrder(['12/16(水)', '09:00', '1:00', '12/17(木)']);
    }

    private function createWorkingUser(): User
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create(['clock_out_at' => null]);

        return $user;
    }

    private function postStamp(string $action): void
    {
        $this->from('/attendance')->post('/attendance', ['action' => $action]);
    }
}
