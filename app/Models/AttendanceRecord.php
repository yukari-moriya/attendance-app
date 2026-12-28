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

    /**
     * 今の時刻で退勤を打刻する
     */
    public function clockOut(): void
    {
        $this->update(['clock_out_at' => now()->format('H:i:s')]);
    }

    /**
     * 今の時刻で休憩を始める
     *
     * @return BreakTime  始めた休憩
     */
    public function startBreak(): BreakTime
    {
        return $this->breaks()->create(['started_at' => now()->format('H:i:s')]);
    }

    /**
     * 終わっていない休憩を、今の時刻で終える
     */
    public function endBreak(): void
    {
        $this->breaks()
            ->whereNull('ended_at')
            ->update(['ended_at' => now()->format('H:i:s')]);
    }

    /**
     * 勤怠を書き換え、休憩をすべて置き換える。直接修正と承認で使う
     *
     * @param  array<string, string>  $attributes  clock_in_at、clock_out_at、comment
     * @param  array<int, array<string, string>>  $breaks  started_at と ended_at の組
     */
    public function updateWithBreaks(array $attributes, array $breaks): void
    {
        DB::transaction(function () use ($attributes, $breaks) {
            $this->update($attributes);
            $this->breaks()->delete();
            $this->breaks()->createMany($breaks);
        });
    }

    /**
     * 終わった休憩の合計を求める
     *
     * @return int  分
     */
    public function totalBreakMinutes(): int
    {
        return $this->breaks
            ->whereNotNull('ended_at')
            ->sum(fn (BreakTime $break) => self::toMinutes($break->ended_at) - self::toMinutes($break->started_at));
    }

    /**
     * 出勤から退勤までの時間から、休憩の合計を引いて、勤務時間を求める
     *
     * @return int|null  分。退勤していなければ null
     */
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
