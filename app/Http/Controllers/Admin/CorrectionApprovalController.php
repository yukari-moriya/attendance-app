<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CorrectionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CorrectionApprovalController extends Controller
{
    public function show(CorrectionRequest $correctionRequest): View
    {
        $correctionRequest->load(['attendanceRecord.user', 'breaks']);

        return view('admin.correction-request-approval', [
            'user' => $correctionRequest->attendanceRecord->user,
            'correctionRequest' => $correctionRequest,
        ]);
    }

    public function approve(CorrectionRequest $correctionRequest): RedirectResponse
    {
        if ($correctionRequest->isPending()) {
            $correctionRequest->approve();
        }

        return redirect()->route('admin.correction-requests.show', $correctionRequest);
    }
}
