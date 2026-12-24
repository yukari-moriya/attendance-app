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
    public function list(Request $request): View
    {
        if (AuthServiceProvider::findLoggedInGuard() === AuthServiceProvider::GUARD_ADMIN) {
            return view('admin.correction-request-list', [
                'correctionRequests' => CorrectionRequest::with('attendanceRecord.user')
                    ->orderByRequestedAt()
                    ->get(),
            ]);
        }

        $user = $request->user();

        return view('user.correction-request-list', [
            'user' => $user,
            'correctionRequests' => $user->correctionRequests()
                ->with('attendanceRecord')
                ->orderByRequestedAt()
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
