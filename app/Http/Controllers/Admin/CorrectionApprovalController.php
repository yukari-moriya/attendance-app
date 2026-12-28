<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CorrectionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CorrectionApprovalController extends Controller
{
    /**
     * 修正申請の承認画面（PG13）を出す
     *
     * @param  CorrectionRequest  $correctionRequest  開く申請
     * @return View  承認画面
     */
    public function show(CorrectionRequest $correctionRequest): View
    {
        $correctionRequest->load(['attendanceRecord.user', 'breaks']);

        return view('admin.admin-application-detail', [
            'user' => $correctionRequest->attendanceRecord->user,
            'application' => $correctionRequest,
        ]);
    }

    /**
     * 修正申請を承認する。承認済みなら、何も変えない（D17）
     *
     * @param  CorrectionRequest  $correctionRequest  承認する申請
     * @return RedirectResponse  承認画面へ戻す
     */
    public function approve(CorrectionRequest $correctionRequest): RedirectResponse
    {
        if ($correctionRequest->isPending()) {
            $correctionRequest->approve();
        }

        return redirect()->route('admin.correction-requests.show', $correctionRequest);
    }
}
