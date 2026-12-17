<?php

namespace Database\Factories;

use App\Models\AttendanceRecord;
use App\Models\CorrectionRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CorrectionRequest>
 */
class CorrectionRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attendance_record_id' => AttendanceRecord::factory(),
            'clock_in_at' => '09:00:00',
            'clock_out_at' => '18:00:00',
            'comment' => '電車遅延のため',
        ];
    }
}
