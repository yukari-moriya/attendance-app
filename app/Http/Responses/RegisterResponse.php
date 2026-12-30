<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    /**
     * 会員登録のあと、メール認証誘導画面へ移す（FN011）
     *
     * @param  Request  $request
     */
    public function toResponse(mixed $request): RedirectResponse
    {
        return redirect()->route('verification.notice');
    }
}
