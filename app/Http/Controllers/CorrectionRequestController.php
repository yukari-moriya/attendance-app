<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceDetailRequest;
use App\Models\AttendanceRecord;
use App\Models\CorrectionRequest;
use App\Providers\AuthServiceProvider;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CorrectionRequestController extends Controller
{
    /**
     * 申請一覧を出す。管理者の側なら全ユーザーの申請（PG12）、一般ユーザーの側なら自分の申請（PG06）
     *
     * @param  Request  $request  リクエスト
     * @return View  申請一覧画面
     */
    public function list(Request $request): View
    {
        if (AuthServiceProvider::findLoggedInGuard() === AuthServiceProvider::GUARD_ADMIN) {
            return view('admin.admin-application-list', [
                'applications' => CorrectionRequest::with('attendanceRecord.user')
                    ->orderByRequestedAt()
                    ->get(),
            ]);
        }

        $user = $request->user();

        return view('user.user-application-list', [
            'user' => $user,
            'formattedApplications' => $user->correctionRequests()
                ->with('attendanceRecord')
                ->orderByRequestedAt()
                ->get()
                ->map(fn (CorrectionRequest $correctionRequest) => $correctionRequest->toListRow()),
        ]);
    }

    /**
     * 修正申請を作る。承認待ちの申請があれば、何も作らない（D17）
     *
     * @param  AttendanceDetailRequest  $request  検証を通った修正の内容
     * @param  AttendanceRecord  $attendanceRecord  直す勤怠
     * @return RedirectResponse  勤怠詳細画面へ戻す
     */
    public function store(AttendanceDetailRequest $request, AttendanceRecord $attendanceRecord): RedirectResponse
    {
        if ($attendanceRecord->pendingCorrectionRequest()->doesntExist()) {
            CorrectionRequest::createWithBreaks(
                $attendanceRecord,
                $request->attendanceAttributes(),
                $request->breakRows(),
            );
        }

        return redirect()->route('attendance-records.show', $attendanceRecord);
    }
}
