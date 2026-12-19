<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClockInTest extends TestCase
{
    use RefreshDatabase;

    public function testClockInChangesStatusToWorking(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('value="clock_in"', false);

        $this->from('/attendance')->post('/attendance', ['action' => 'clock_in']);
        $response = $this->get('/attendance');

        $response->assertSee('出勤中');
    }

    public function testHidesClockInButtonAfterClockOut(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertOk();
        $response->assertDontSee('value="clock_in"', false);
    }
}
