<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationGuardTest extends TestCase
{
    use RefreshDatabase;

    public function testAdminLogsInFromUserLogin(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/attendance');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertGuest('admin');
    }

    public function testForbidsAdminScreensOnUserSide(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create(), 'web')->get('/admin/attendance/list');

        $response->assertForbidden();
    }

    public function testForbidsUserScreensOnAdminSide(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/attendance');

        $response->assertForbidden();
    }

    public function testRedirectsLoginScreenToLoggedInSide(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'web')->get('/admin/login')->assertRedirect('/attendance');

        // web のログインを残したままだと、admin だけでログインしている場合を確かめられない
        Auth::forgetGuards();

        $this->actingAs($admin, 'admin')->get('/login')->assertRedirect('/admin/attendance/list');
    }
}
