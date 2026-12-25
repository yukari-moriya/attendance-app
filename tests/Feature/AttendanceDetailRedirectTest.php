<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDetailRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function testRedirectsToUserDetailOnUserSide(): void
    {
        $user = User::factory()->create();
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create();

        $response = $this->actingAs($user, 'web')->post('/attendance/'.$attendanceRecord->id);

        $response->assertStatus(307);
        $response->assertRedirect('/attendance/detail/'.$attendanceRecord->id);
    }

    public function testRedirectsToAdminDetailOnAdminSide(): void
    {
        $attendanceRecord = AttendanceRecord::factory()->create();

        $response = $this->actingAs(User::factory()->admin()->create(), 'admin')->post('/attendance/'.$attendanceRecord->id);

        $response->assertStatus(307);
        $response->assertRedirect('/admin/attendance/'.$attendanceRecord->id);
    }
}
