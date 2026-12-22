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

    public function listMonthly(Request $request, User $user): View
    {
        abort_if($user->is_admin, 404);

        $month = $this->resolveMonth($request->query('month'));

        return view('admin.staff-attendance-list', [
            'user' => $user,
            'month' => $month,
            'previousMonth' => $month->subMonth()->format('Y-m'),
            'nextMonth' => $month->addMonth()->format('Y-m'),
            'attendanceRows' => $user->monthlyAttendanceRows($month),
        ]);
    }
}
