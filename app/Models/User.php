<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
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
        'admin_status' => 'boolean',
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

    /**
     * 今日の勤怠と休憩から、今の打刻ステータスを求める（D4）
     *
     * @return string ATTENDANCE_STATUS_* のどれか
     */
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

    /**
     * 提供 Blade が読む名前（D15）
     */
    public function getAttendanceStatusAttribute(): string
    {
        return self::ATTENDANCE_STATUS_LABELS[$this->attendanceStatus()];
    }

    /**
     * 月次一覧（PG04・PG11）に出す、1日から末日までの行を組み立てる
     *
     * @param  CarbonImmutable  $month  表示月
     * @return Collection<int, array<string, int|string|null>> 勤怠がない日は、date 以外が null
     */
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
                ?? array_fill_keys(['id', 'clock_in', 'clock_out', 'total_break_time', 'total_time'], null);

            return ['date' => $date->isoFormat('MM/DD(ddd)')] + $attendanceRow;
        });
    }

    /**
     * 今日の勤怠を作り、今の時刻で出勤を打刻する
     *
     * @return AttendanceRecord 作った勤怠
     */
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
}
