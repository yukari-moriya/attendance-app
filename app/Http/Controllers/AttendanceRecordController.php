<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesMonth;
use App\Http\Controllers\Concerns\RestoresDetailInput;
use App\Models\AttendanceRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AttendanceRecordController extends Controller
{
    use ResolvesMonth, RestoresDetailInput;

    /**
     * ログイン中のユーザーの、月次の勤怠一覧（PG04）を出す
     *
     * @param  Request  $request  表示月（?date=2026-12）を持つリクエスト
     * @return View  勤怠一覧画面
     */
    public function listMonthly(Request $request): View
    {
        $month = $this->resolveMonth($request->query('date'));

        return view('user.user-attendance-list', [
            'date' => $month,
            'previousMonth' => $month->subMonth()->format('Y-m'),
            'nextMonth' => $month->addMonth()->format('Y-m'),
            'formattedAttendanceRecords' => $request->user()->monthlyAttendanceRows($month),
        ]);
    }

    /**
     * 自分の勤怠の詳細（PG05）を出す。承認待ちの申請があれば、申請の内容を出す
     *
     * @param  Request  $request  リクエスト
     * @param  AttendanceRecord  $attendanceRecord  開く勤怠
     * @return View  勤怠詳細画面
     */
    public function show(Request $request, AttendanceRecord $attendanceRecord): View
    {
        $this->authorize('view', $attendanceRecord);

        $attendanceRecord->load(['breaks', 'pendingCorrectionRequest.breaks', 'pendingCorrectionRequest.attendanceRecord']);
        $pendingCorrectionRequest = $attendanceRecord->pendingCorrectionRequest;

        $detail = $pendingCorrectionRequest?->toDetail()
            ?? $this->restoreDetailInput($request, $attendanceRecord->toDetail());

        return view('user.user-detail', [
            'user' => $request->user(),
            'data' => ['id' => $attendanceRecord->id, 'application' => $pendingCorrectionRequest] + $detail,
        ]);
    }
}
