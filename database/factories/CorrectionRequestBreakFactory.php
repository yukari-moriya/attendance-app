<?php

namespace Database\Factories;

use App\Models\CorrectionRequest;
use App\Models\CorrectionRequestBreak;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CorrectionRequestBreak>
 */
class CorrectionRequestBreakFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'correction_request_id' => CorrectionRequest::factory(),
            'started_at' => '12:00:00',
            'ended_at' => '13:00:00',
        ];
    }
}
