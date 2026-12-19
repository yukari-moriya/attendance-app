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
}
