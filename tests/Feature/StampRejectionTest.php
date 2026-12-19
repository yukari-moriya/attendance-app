<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\BreakTime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StampRejectionTest extends TestCase
{
    use RefreshDatabase;

    public function testRejectsStampsWhenOffDuty(): void
    {
        $user = User::factory()->create();

        $this->assertStampsRejected($user, ['clock_out', 'start_break', 'end_break']);
    }

    public function testRejectsStampsWhenWorking(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create(['clock_out_at' => null]);

        $this->assertStampsRejected($user, ['clock_in', 'end_break']);
    }

    public function testRejectsStampsWhenOnBreak(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create(['clock_out_at' => null]);
        BreakTime::factory()->for($attendanceRecord)->create(['ended_at' => null]);

        $this->assertStampsRejected($user, ['clock_in', 'clock_out', 'start_break']);
    }

    public function testRejectsStampsWhenClockedOut(): void
    {
        $user = User::factory()->create();
        AttendanceRecord::factory()->for($user)->create();

        $this->assertStampsRejected($user, ['clock_in', 'clock_out', 'start_break', 'end_break']);
    }

    /**
     * @param  array<int, string>  $actions
     */
    private function assertStampsRejected(User $user, array $actions): void
    {
        $rowsBefore = $this->encodeStampRows();

        foreach ($actions as $action) {
            $response = $this->actingAs($user)->from('/attendance')->post('/attendance', ['action' => $action]);

            $response->assertRedirect('/attendance');
            $this->assertSame($rowsBefore, $this->encodeStampRows());
        }
    }

    private function encodeStampRows(): string
    {
        return json_encode([DB::table('attendance_records')->get(), DB::table('breaks')->get()]);
    }
}
