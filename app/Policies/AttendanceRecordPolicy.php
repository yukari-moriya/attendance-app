<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    public function view(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $user->is_admin || $attendanceRecord->user_id === $user->id;
    }

    public function requestCorrection(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }
}
