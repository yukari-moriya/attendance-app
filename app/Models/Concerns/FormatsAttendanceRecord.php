<?php

namespace App\Models\Concerns;

use App\Models\BreakTime;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;

/**
 * 勤怠を、提供 Blade が読む名前と形に変換する（D15）。
 */
trait FormatsAttendanceRecord
{
    protected function totalBreakTime(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->clock_out_at && $this->breaks->whereNotNull('ended_at')->isEmpty()) {
                return null;
            }

            return self::toDuration($this->totalBreakMinutes());
        });
    }

    protected function totalTime(): Attribute
    {
        return Attribute::get(function (): ?string {
            $minutes = $this->totalWorkMinutes();

            return $minutes === null ? null : self::toDuration($minutes);
        });
    }

    // ここから続く get...Attribute() は、提供 Blade が読む名前のためのもの（D15）
    public function getDateAttribute(): Carbon
    {
        return $this->worked_on;
    }

    public function getClockInAttribute(): string
    {
        return $this->clock_in_at;
    }

    public function getClockOutAttribute(): ?string
    {
        return $this->clock_out_at;
    }

    public function toListRow(): array
    {
        return [
            'id' => $this->id,
            'clock_in' => self::toShortTime($this->clock_in_at),
            'clock_out' => self::toShortTime($this->clock_out_at),
            'total_break_time' => $this->total_break_time,
            'total_time' => $this->total_time,
        ];
    }

    public function toDetail(): array
    {
        return [
            'year' => $this->worked_on->format('Y年'),
            'date' => $this->worked_on->format('n月j日'),
            'clock_in' => self::toShortTime($this->clock_in_at),
            'clock_out' => self::toShortTime($this->clock_out_at),
            'breaks' => $this->breaks->map(fn (BreakTime $break) => [
                'break_in' => self::toShortTime($break->started_at),
                'break_out' => self::toShortTime($break->ended_at),
            ])->all(),
            'comment' => $this->comment,
        ];
    }

    private static function toDuration(int $minutes): string
    {
        return intdiv($minutes, 60).':'.sprintf('%02d', $minutes % 60);
    }

    public static function toShortTime(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }
}
