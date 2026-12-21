<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceDetailRequest;
use App\Models\AttendanceRecord;
use App\Models\CorrectionRequest;
use Illuminate\Http\RedirectResponse;

class CorrectionRequestController extends Controller
{
    public function store(AttendanceDetailRequest $request, AttendanceRecord $attendanceRecord): RedirectResponse
    {
        if ($attendanceRecord->pendingCorrectionRequest()->doesntExist()) {
            $validated = $request->safe();

            CorrectionRequest::createWithBreaks(
                $attendanceRecord,
                $validated->except('breaks'),
                $validated->input('breaks', []),
            );
        }

        return redirect()->route('attendance-records.show', $attendanceRecord);
    }
}
