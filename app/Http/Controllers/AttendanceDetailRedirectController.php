<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\CorrectionRequest;
use App\Providers\AuthServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * 提供 Blade のリンク先・送信先を、画面設計のパスへ転送する（D16）。
 * 修正の送信の内容を失わないように、メソッドと内容を保つ 307 を使う。
 */
class AttendanceDetailRedirectController extends Controller
{
    /**
     * ログインしている側の勤怠詳細へ転送する
     *
     * @param  AttendanceRecord  $attendanceRecord  開く勤怠
     * @return RedirectResponse  PG05 か PG09 への 307 の転送
     */
    public function redirectToDetail(AttendanceRecord $attendanceRecord): RedirectResponse
    {
        $routeName = AuthServiceProvider::findLoggedInGuard() === AuthServiceProvider::GUARD_ADMIN
            ? 'admin.attendance-records.show'
            : 'attendance-records.show';

        return redirect()->route($routeName, $attendanceRecord, Response::HTTP_TEMPORARY_REDIRECT);
    }

    /**
     * 申請から、その勤怠の詳細へ転送する
     *
     * @param  CorrectionRequest  $correctionRequest  開く申請
     * @return RedirectResponse  PG05 への 307 の転送
     */
    public function redirectFromCorrectionRequest(CorrectionRequest $correctionRequest): RedirectResponse
    {
        return redirect()->route(
            'attendance-records.show',
            $correctionRequest->attendance_record_id,
            Response::HTTP_TEMPORARY_REDIRECT,
        );
    }
}
