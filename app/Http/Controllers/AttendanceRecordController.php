<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesMonth;
use App\Models\AttendanceRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AttendanceRecordController extends Controller
{
    use ResolvesMonth;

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

    public function show(Request $request, AttendanceRecord $attendanceRecord): View
    {
        $this->authorize('view', $attendanceRecord);

        $attendanceRecord->load(['breaks', 'pendingCorrectionRequest.breaks', 'pendingCorrectionRequest.attendanceRecord']);
        $pendingCorrectionRequest = $attendanceRecord->pendingCorrectionRequest;

        return view('user.attendance-detail', [
            'user' => $request->user(),
            'attendanceRecord' => $attendanceRecord,
            'detail' => ($pendingCorrectionRequest ?? $attendanceRecord)->toDetail(),
            'hasPendingCorrectionRequest' => $pendingCorrectionRequest !== null,
        ]);
    }
}
