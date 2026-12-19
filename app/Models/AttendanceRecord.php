<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
}
