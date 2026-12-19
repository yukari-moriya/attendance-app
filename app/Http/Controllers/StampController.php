<?php

namespace App\Http\Controllers;

use App\Http\Requests\StampRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StampController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('user.stamp', [
            'attendanceStatus' => $user->attendanceStatus(),
            'attendanceStatusLabel' => $user->attendanceStatusLabel(),
            'formattedDate' => now()->isoFormat('YYYY年M月D日(ddd)'),
            'formattedTime' => now()->format('H:i'),
        ]);
    }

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
