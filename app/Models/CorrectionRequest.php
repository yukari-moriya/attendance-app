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

    public static function createWithBreaks(AttendanceRecord $attendanceRecord, array $attributes, array $breaks): CorrectionRequest
    {
        return DB::transaction(function () use ($attendanceRecord, $attributes, $breaks) {
            $correctionRequest = $attendanceRecord->correctionRequests()->create($attributes);
            $correctionRequest->breaks()->createMany($breaks);

            return $correctionRequest;
        });
    }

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

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
