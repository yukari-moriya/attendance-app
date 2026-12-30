<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function testSendsVerificationEmailOnRegister(): void
    {
        Notification::fake();

        $this->from('/register')->post('/register', [
            'name' => '山田 太郎',
            'email' => 'taro@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        Notification::assertSentTo(User::where('email', 'taro@example.com')->firstOrFail(), VerifyEmail::class);
    }

    public function testShowsLinkToVerificationSite(): void
    {
        $response = $this->actingAs(User::factory()->unverified()->create())->get('/email/verify');

        $response->assertSee('認証はこちらから');
        $response->assertSee('href="http://localhost:8025"', false);
    }

    public function testRedirectsToStampAfterVerification(): void
    {
        $user = User::factory()->unverified()->create();
        $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $response = $this->actingAs($user)->get($verificationUrl);

        $response->assertRedirect('/attendance');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function testRedirectsUnverifiedUserToNoticeOnLogin(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->followingRedirects()->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSee('メール認証を完了してください。');
    }

    public function testResendsVerificationEmail(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->from('/email/verify')
            ->post('/email/verification-notification');

        Notification::assertSentTo($user, VerifyEmail::class);
        $response->assertSee('認証メールを再送しました');
    }

    public function testRedirectsUnverifiedUserFromUserScreens(): void
    {
        $user = User::factory()->unverified()->create();
        $attendanceRecord = AttendanceRecord::factory()->for($user)->create();

        $this->actingAs($user);

        $this->get('/attendance/list')->assertRedirect('/email/verify');
        $this->get('/stamp_correction_request/list')->assertRedirect('/email/verify');
        $this->get("/attendance/{$attendanceRecord->id}")->assertRedirect('/email/verify');
    }
}
