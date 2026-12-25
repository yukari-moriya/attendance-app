<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceRecord extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'worked_on',
        'clock_in_at',
        'clock_out_at',
        'comment',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'worked_on' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(BreakTime::class)->orderBy('started_at');
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(CorrectionRequest::class);
    }

    public function pendingCorrectionRequest(): HasOne
    {
        return $this->hasOne(CorrectionRequest::class)
            ->where('status', CorrectionRequest::STATUS_PENDING);
    }

    public function clockOut(): void
    {
        $this->update(['clock_out_at' => now()->format('H:i:s')]);
    }

    public function startBreak(): BreakTime
    {
        return $this->breaks()->create(['started_at' => now()->format('H:i:s')]);
    }

    public function endBreak(): void
    {
        $this->breaks()
            ->whereNull('ended_at')
            ->update(['ended_at' => now()->format('H:i:s')]);
    }

    public function updateWithBreaks(array $attributes, array $breaks): void
    {
        DB::transaction(function () use ($attributes, $breaks) {
            $this->update($attributes);
            $this->breaks()->delete();
            $this->breaks()->createMany($breaks);
        });
    }

    public function totalBreakMinutes(): int
    {
        return $this->breaks
            ->whereNotNull('ended_at')
            ->sum(fn (BreakTime $break) => self::toMinutes($break->ended_at) - self::toMinutes($break->started_at));
    }

    public function totalWorkMinutes(): ?int
    {
        if (! $this->clock_out_at) {
            return null;
        }

        return self::toMinutes($this->clock_out_at) - self::toMinutes($this->clock_in_at) - $this->totalBreakMinutes();
    }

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

    private static function toMinutes(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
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
