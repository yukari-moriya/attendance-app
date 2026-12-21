<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ATTENDANCE_STATUS_OFF_DUTY = 'off_duty';

    public const ATTENDANCE_STATUS_WORKING = 'working';

    public const ATTENDANCE_STATUS_ON_BREAK = 'on_break';

    public const ATTENDANCE_STATUS_CLOCKED_OUT = 'clocked_out';

    public const ATTENDANCE_STATUS_LABELS = [
        self::ATTENDANCE_STATUS_OFF_DUTY => '勤務外',
        self::ATTENDANCE_STATUS_WORKING => '出勤中',
        self::ATTENDANCE_STATUS_ON_BREAK => '休憩中',
        self::ATTENDANCE_STATUS_CLOCKED_OUT => '退勤済',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
    ];

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function todayAttendanceRecord(): HasOne
    {
        return $this->hasOne(AttendanceRecord::class)
            ->where('worked_on', today()->toDateString());
    }

    public function correctionRequests(): HasManyThrough
    {
        return $this->hasManyThrough(CorrectionRequest::class, AttendanceRecord::class);
    }

    public function attendanceStatus(): string
    {
        $attendanceRecord = $this->todayAttendanceRecord;

        if (! $attendanceRecord) {
            return self::ATTENDANCE_STATUS_OFF_DUTY;
        }

        if ($attendanceRecord->clock_out_at) {
            return self::ATTENDANCE_STATUS_CLOCKED_OUT;
        }

        if ($attendanceRecord->breaks()->whereNull('ended_at')->exists()) {
            return self::ATTENDANCE_STATUS_ON_BREAK;
        }

        return self::ATTENDANCE_STATUS_WORKING;
    }

    public function attendanceStatusLabel(): string
    {
        return self::ATTENDANCE_STATUS_LABELS[$this->attendanceStatus()];
    }

    public function hasClockedOutToday(): bool
    {
        return $this->attendanceStatus() === self::ATTENDANCE_STATUS_CLOCKED_OUT;
    }

    public function monthlyAttendanceRows(CarbonImmutable $month): Collection
    {
        $attendanceRecords = $this->attendanceRecords()
            ->with('breaks')
            ->whereBetween('worked_on', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->get()
            ->keyBy(fn (AttendanceRecord $attendanceRecord) => $attendanceRecord->worked_on->toDateString());

        return collect(range(1, $month->daysInMonth))->map(function (int $day) use ($month, $attendanceRecords) {
            $date = $month->day($day);
            $attendanceRow = $attendanceRecords->get($date->toDateString())?->toListRow()
                ?? array_fill_keys(['id', 'clock_in_at', 'clock_out_at', 'total_break_time', 'total_time'], null);

            return ['date' => $date->isoFormat('MM/DD(ddd)')] + $attendanceRow;
        });
    }

    public function clockIn(): AttendanceRecord
    {
        $attendanceRecord = $this->attendanceRecords()->create([
            'worked_on' => today(),
            'clock_in_at' => now()->format('H:i:s'),
        ]);

        // 読み込み済みの「今日の勤怠なし」が残ると、同じインスタンスでは勤務外のままになる
        $this->setRelation('todayAttendanceRecord', $attendanceRecord);

        return $attendanceRecord;
    }

    public function scopeStaff(Builder $query): void
    {
        $query->where('is_admin', false);
    }
}
