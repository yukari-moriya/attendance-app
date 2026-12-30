<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse as EmailVerificationNotificationSentResponseContract;

class EmailVerificationNotificationSentResponse implements EmailVerificationNotificationSentResponseContract
{
    /**
     * 再送のあと、提供 Blade が読む message にメッセージを入れて、メール認証誘導画面へ戻す（FN012）
     *
     * @param  Request  $request
     */
    public function toResponse(mixed $request): RedirectResponse
    {
        return redirect()->route('verification.notice')->with('message', '認証メールを再送しました');
    }
}
