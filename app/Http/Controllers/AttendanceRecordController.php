<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AttendanceRecordController extends Controller
{
    public function listMonthly(Request $request): View
    {
        $month = $this->resolveMonth($request->query('month'));

        return view('user.attendance-list', [
            'month' => $month,
            'previousMonth' => $month->subMonth()->format('Y-m'),
            'nextMonth' => $month->addMonth()->format('Y-m'),
            'attendanceRows' => $request->user()->monthlyAttendanceRows($month),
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

    private function resolveMonth(mixed $month): CarbonImmutable
    {
        $isValid = Validator::make(['month' => $month], ['month' => 'required|date_format:Y-m'])->passes();

        if (! $isValid) {
            return now()->startOfMonth()->toImmutable();
        }

        return CarbonImmutable::createFromFormat('!Y-m', $month);
    }
}
