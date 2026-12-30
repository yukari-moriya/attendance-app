<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsErrorWhenNameIsEmpty(): void
    {
        $response = $this->from('/register')->post('/register', $this->makeRegisterInput(['name' => '']));

        $response->assertSessionHasErrors(['name' => 'お名前を入力してください']);
    }

    public function testShowsErrorWhenEmailIsEmpty(): void
    {
        $response = $this->from('/register')->post('/register', $this->makeRegisterInput(['email' => '']));

        $response->assertSessionHasErrors(['email' => 'メールアドレスを入力してください']);
    }

    public function testShowsErrorWhenPasswordIsTooShort(): void
    {
        $response = $this->from('/register')->post('/register', $this->makeRegisterInput([
            'password' => 'pass123',
            'password_confirmation' => 'pass123',
        ]));

        $response->assertSessionHasErrors(['password' => 'パスワードは8文字以上で入力してください']);
    }

    public function testShowsErrorWhenPasswordConfirmationDoesNotMatch(): void
    {
        $response = $this->from('/register')->post('/register', $this->makeRegisterInput([
            'password_confirmation' => 'different123',
        ]));

        $response->assertSessionHasErrors(['password_confirmation' => 'パスワードと一致しません']);
    }

    public function testShowsErrorWhenPasswordIsEmpty(): void
    {
        $response = $this->from('/register')->post('/register', $this->makeRegisterInput(['password' => '']));

        $response->assertSessionHasErrors(['password' => 'パスワードを入力してください']);
    }

    public function testRegistersUser(): void
    {
        $response = $this->from('/register')->post('/register', $this->makeRegisterInput());

        $this->assertDatabaseHas('users', [
            'name' => '山田 太郎',
            'email' => 'taro@example.com',
            'admin_status' => false,
        ]);
        $response->assertRedirect('/email/verify');
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function makeRegisterInput(array $overrides = []): array
    {
        return array_merge([
            'name' => '山田 太郎',
            'email' => 'taro@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }
}
