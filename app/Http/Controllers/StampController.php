<?php

namespace App\Http\Controllers;

use App\Http\Requests\StampRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StampController extends Controller
{
    /**
     * 打刻画面（PG03）を出す
     *
     * @param  Request  $request  リクエスト
     * @return View  打刻画面
     */
    public function show(Request $request): View
    {
        return view('user.attendance-register', [
            'user' => $request->user(),
            'formattedDate' => now()->isoFormat('YYYY年M月D日(ddd)'),
            'formattedTime' => now()->format('H:i'),
        ]);
    }

    /**
     * 押したボタンに合わせて打刻する
     *
     * @param  StampRequest  $request  今のステータスで押せる打刻だけを通したリクエスト
     * @return RedirectResponse  打刻画面へ戻す
     */
    public function store(StampRequest $request): RedirectResponse
    {
        $user = $request->user();

        match ($request->validated('action')) {
            StampRequest::ACTION_CLOCK_IN => $user->clockIn(),
            StampRequest::ACTION_CLOCK_OUT => $user->todayAttendanceRecord->clockOut(),
            StampRequest::ACTION_START_BREAK => $user->todayAttendanceRecord->startBreak(),
            StampRequest::ACTION_END_BREAK => $user->todayAttendanceRecord->endBreak(),
        };

        return redirect()->route('stamp.show');
    }
}
