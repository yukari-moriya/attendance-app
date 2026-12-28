<?php

namespace App\Http\Responses;

use App\Providers\AuthServiceProvider;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    /**
     * ログインした画面の側の、最初の画面へ移す
     *
     * @param  Request  $request
     */
    public function toResponse(mixed $request): RedirectResponse
    {
        $guard = $request->is('admin/login') ? AuthServiceProvider::GUARD_ADMIN : AuthServiceProvider::GUARD_WEB;

        return redirect(RouteServiceProvider::homePathFor($guard));
    }
}
