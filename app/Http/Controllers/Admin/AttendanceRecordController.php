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

    public function show(Request $request, AttendanceRecord $attendanceRecord): View
    {
        $attendanceRecord->load(['user', 'breaks']);

        $detail = $this->restoreDetailInput($request, $attendanceRecord->toDetail());

        return view('admin.admin-detail', [
            'user' => $attendanceRecord->user,
            'attendanceRecord' => ['id' => $attendanceRecord->id] + $detail,
        ]);
    }

    public function update(AttendanceDetailRequest $request, AttendanceRecord $attendanceRecord): RedirectResponse
    {
        $attendanceRecord->updateWithBreaks($request->attendanceAttributes(), $request->breakRows());

        return redirect()->route('admin.attendance-records.show', $attendanceRecord);
    }

    private function resolveDate(mixed $date): CarbonImmutable
    {
        $isValid = Validator::make(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->passes();

        if (! $isValid) {
            return today()->toImmutable();
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $date);
    }
}
