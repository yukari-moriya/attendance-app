<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClockOutTest extends TestCase
{
    use RefreshDatabase;

    public function testClockOutChangesStatusToClockedOut(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create(['clock_out_at' => null]);

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('value="clock_out"', false);

        $this->from('/attendance')->post('/attendance', ['action' => 'clock_out']);
        $response = $this->get('/attendance');

        $response->assertSee('退勤済');
    }

    public function testShowsClockOutTimeOnAttendanceList(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from('/attendance')->post('/attendance', ['action' => 'clock_in']);
        $this->travelTo(now()->setTime(18, 0));
        $this->from('/attendance')->post('/attendance', ['action' => 'clock_out']);
        $response = $this->get('/attendance/list');

        $response->assertSeeInOrder(['12/16(水)', '09:00', '18:00', '0:00', '9:00', '12/17(木)']);
    }
}
