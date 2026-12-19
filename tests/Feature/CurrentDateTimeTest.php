<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrentDateTimeTest extends TestCase
{
    use RefreshDatabase;

    public function testShowsCurrentDateTime(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertSee('2026年12月16日(水)');
        $response->assertSee('09:00');
    }
}
