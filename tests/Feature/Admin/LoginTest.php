<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsErrorWhenEmailIsEmpty(): void
    {
        User::factory()->admin()->create();

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => '',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);
    }

    public function testShowsErrorWhenPasswordIsEmpty(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => $admin->email,
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['password' => 'パスワードを入力してください']);
    }

    public function testShowsErrorWhenCredentialsDoNotMatch(): void
    {
        User::factory()->admin()->create();

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => 'unregistered@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors(['email' => 'ログイン情報が登録されていません']);
        $this->assertGuest();
    }
}
