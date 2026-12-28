<?php

namespace App\Models;

use App\Models\Concerns\FormatsAttendanceRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class AttendanceRecord extends Model
{
    use FormatsAttendanceRecord, HasFactory;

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

    private static function toMinutes(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }
}
