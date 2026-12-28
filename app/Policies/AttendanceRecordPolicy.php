<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    /**
     * 勤怠の詳細を開けるかを確かめる
     *
     * @param  User  $user  ログイン中のユーザー
     * @param  AttendanceRecord  $attendanceRecord  開く勤怠
     * @return bool  本人の勤怠なら true
     */
    public function view(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }

    /**
     * 修正申請を送れるかを確かめる
     *
     * @param  User  $user  ログイン中のユーザー
     * @param  AttendanceRecord  $attendanceRecord  直す勤怠
     * @return bool  本人の勤怠なら true
     */
    public function requestCorrection(User $user, AttendanceRecord $attendanceRecord): bool
    {
        return $attendanceRecord->user_id === $user->id;
    }
}
