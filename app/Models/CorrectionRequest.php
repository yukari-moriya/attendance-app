<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class CorrectionRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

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
}
