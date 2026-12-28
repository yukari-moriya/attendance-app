<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesMonth;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StaffAttendanceController extends Controller
{
    use ResolvesMonth;

    /**
     * 選んだユーザーの、月次の勤怠一覧（PG11）を出す
     *
     * @param  Request  $request  表示月（?date=2026-12）を持つリクエスト
     * @param  User  $user  選んだユーザー
     * @return View  スタッフ別勤怠一覧画面
     */
    public function listMonthly(Request $request, User $user): View
    {
        $month = $this->resolveMonth($request->query('date'));

        return view('admin.staff-attendance-list', [
            'user' => $user,
            'date' => $month,
            'previousMonth' => $month->subMonth()->format('Y-m'),
            'nextMonth' => $month->addMonth()->format('Y-m'),
            'formattedAttendanceRecords' => $user->monthlyAttendanceRows($month),
        ]);
    }
}
