<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceDetailRequest;
use App\Models\AttendanceRecord;
use App\Models\CorrectionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CorrectionRequestController extends Controller
{
    public function list(Request $request): View
    {
        $user = $request->user();

        return view('user.correction-request-list', [
            'user' => $user,
            'correctionRequests' => $user->correctionRequests()
                ->with('attendanceRecord')
                ->orderBy('correction_requests.created_at')
                ->orderBy('correction_requests.id')
                ->get(),
        ]);
    }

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
