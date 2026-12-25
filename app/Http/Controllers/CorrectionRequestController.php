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
