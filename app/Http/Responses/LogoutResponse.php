<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

class LogoutResponse implements LogoutResponseContract
{
    /**
     * ログアウトした側のログイン画面へ移す
     *
     * @param  Request  $request
     */
    public function toResponse(mixed $request): RedirectResponse
    {
        return redirect()->route($request->is('admin/logout') ? 'admin.login' : 'login');
    }
}
