<?php

namespace App\Http\Responses;

use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;

class VerifyEmailResponse implements VerifyEmailResponseContract
{
    /**
     * 認証のあと、前に開こうとした画面があっても、いつも勤怠登録画面（PG03）へ移す（FN011）
     *
     * @param  Request  $request
     */
    public function toResponse(mixed $request): RedirectResponse
    {
        return redirect(RouteServiceProvider::HOME);
    }
}
