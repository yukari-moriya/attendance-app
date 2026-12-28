<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RestoresDetailInput;
use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceDetailRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AttendanceRecordController extends Controller
{
    use RestoresDetailInput;

    /**
     * 全ユーザーの、日次の勤怠一覧（PG08）を出す
     *
     * @param  Request  $request  表示日（?date=2026-12-16）を持つリクエスト
     * @return View  日次勤怠一覧画面
     */
    public function listDaily(Request $request): View
    {
        $date = $this->resolveDate($request->query('date'));

        return view('admin.admin-attendance-list', [
            'date' => $date,
            'previousDay' => $date->subDay()->format('Y-m-d'),
            'nextDay' => $date->addDay()->format('Y-m-d'),
            'users' => User::orderBy('id')->get(),
            'attendanceRecords' => AttendanceRecord::with('breaks')
                ->where('worked_on', $date->toDateString())
                ->get(),
        ]);
    }

    /**
     * 勤怠の詳細（PG09）を出す
     *
     * @param  Request  $request  リクエスト
     * @param  AttendanceRecord  $attendanceRecord  開く勤怠
     * @return View  勤怠詳細画面
     */
    public function show(Request $request, AttendanceRecord $attendanceRecord): View
    {
        $attendanceRecord->load(['user', 'breaks']);

        $detail = $this->restoreDetailInput($request, $attendanceRecord->toDetail());

        return view('admin.admin-detail', [
            'user' => $attendanceRecord->user,
            'attendanceRecord' => ['id' => $attendanceRecord->id] + $detail,
        ]);
    }

    /**
     * 勤怠を直接修正する
     *
     * @param  AttendanceDetailRequest  $request  検証を通った修正の内容
     * @param  AttendanceRecord  $attendanceRecord  直す勤怠
     * @return RedirectResponse  勤怠詳細画面へ戻す
     */
    public function update(AttendanceDetailRequest $request, AttendanceRecord $attendanceRecord): RedirectResponse
    {
        $attendanceRecord->updateWithBreaks($request->attendanceAttributes(), $request->breakRows());

        return redirect()->route('admin.attendance-records.show', $attendanceRecord);
    }

    /**
     * ?date= の値から表示日を決める
     *
     * @param  mixed  $date  ?date= の値（2026-12-16 の形）
     * @return CarbonImmutable  値がないときと形が違うときは今日
     */
    private function resolveDate(mixed $date): CarbonImmutable
    {
        $isValid = Validator::make(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->passes();

        if (! $isValid) {
            return today()->toImmutable();
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $date);
    }
}
