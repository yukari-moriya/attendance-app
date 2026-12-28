<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CorrectionRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_LABELS = [
        self::STATUS_PENDING => '承認待ち',
        self::STATUS_APPROVED => '承認済み',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'attendance_record_id',
        'clock_in_at',
        'clock_out_at',
        'comment',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(CorrectionRequestBreak::class)->orderBy('started_at');
    }

    /**
     * 修正申請を、休憩と一緒に作る
     *
     * @param  AttendanceRecord  $attendanceRecord  直す勤怠
     * @param  array<string, string>  $attributes  clock_in_at、clock_out_at、comment
     * @param  array<int, array<string, string>>  $breaks  started_at と ended_at の組
     * @return CorrectionRequest  作った申請
     */
    public static function createWithBreaks(AttendanceRecord $attendanceRecord, array $attributes, array $breaks): CorrectionRequest
    {
        return DB::transaction(function () use ($attendanceRecord, $attributes, $breaks) {
            $correctionRequest = $attendanceRecord->correctionRequests()->create($attributes);
            $correctionRequest->breaks()->createMany($breaks);

            return $correctionRequest;
        });
    }

    /**
     * 申請を承認し、勤怠を申請の内容に置き換える
     */
    public function approve(): void
    {
        DB::transaction(function () {
            $this->attendanceRecord->updateWithBreaks(
                $this->only(['clock_in_at', 'clock_out_at', 'comment']),
                $this->breaks
                    ->map(fn (CorrectionRequestBreak $break) => $break->only(['started_at', 'ended_at']))
                    ->all(),
            );

            $this->status = self::STATUS_APPROVED;
            $this->save();
        });
    }

    /**
     * 申請日時の古い順に並べる。同じ日時なら ID の順
     *
     * @param  Builder  $query  申請のクエリ
     */
    public function scopeOrderByRequestedAt(Builder $query): void
    {
        $query->orderBy('correction_requests.created_at')
            ->orderBy('correction_requests.id');
    }

    // ここから続く get...Attribute() は、提供 Blade が読む名前のためのもの（D15）
    public function getApprovalStatusAttribute(): string
    {
        return self::STATUS_LABELS[$this->status];
    }

    public function getApplicationDateAttribute(): Carbon
    {
        return $this->created_at;
    }

    public function getNewDateAttribute(): Carbon
    {
        return $this->attendanceRecord->worked_on;
    }

    public function getNewClockInAttribute(): string
    {
        return AttendanceRecord::toShortTime($this->clock_in_at);
    }

    public function getNewClockOutAttribute(): string
    {
        return AttendanceRecord::toShortTime($this->clock_out_at);
    }

    public function getProposalBreaksAttribute(): Collection
    {
        return $this->breaks;
    }

    public function getUserAttribute(): User
    {
        return $this->attendanceRecord->user;
    }

    /**
     * 提供 Blade は AttendanceRecord の綴りで読む（D15）。
     * 綴りが違うと、先に読んだリレーションが使われないので、どちらの綴りでも同じリレーションを返す
     */
    public function getAttendanceRecordAttribute(): AttendanceRecord
    {
        return $this->getRelationValue('attendanceRecord');
    }

    /**
     * 申請一覧（PG06）の1行にする
     *
     * @return array<string, int|string>  日付は 2026/12/16 の形
     */
    public function toListRow(): array
    {
        return [
            'id' => $this->id,
            'approval_status' => $this->approval_status,
            'date' => $this->new_date->format('Y/m/d'),
            'comment' => $this->comment,
            'application_date' => $this->application_date->format('Y/m/d'),
        ];
    }

    /**
     * 申請の内容を、勤怠詳細（PG05）の値にする
     *
     * @return array<string, mixed>  キーは AttendanceRecord::toDetail() と同じ
     */
    public function toDetail(): array
    {
        return [
            'year' => $this->attendanceRecord->worked_on->format('Y年'),
            'date' => $this->attendanceRecord->worked_on->format('n月j日'),
            'clock_in' => AttendanceRecord::toShortTime($this->clock_in_at),
            'clock_out' => AttendanceRecord::toShortTime($this->clock_out_at),
            'breaks' => $this->breaks->map(fn (CorrectionRequestBreak $break) => [
                'break_in' => AttendanceRecord::toShortTime($break->started_at),
                'break_out' => AttendanceRecord::toShortTime($break->ended_at),
            ])->all(),
            'comment' => $this->comment,
        ];
    }

    /**
     * 承認待ちかを確かめる
     *
     * @return bool  承認待ちなら true
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
