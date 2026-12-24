<?php

namespace App\Http\Responses;

use App\Providers\AuthServiceProvider;
use App\Providers\RouteServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $guard = $request->is('admin/login') ? AuthServiceProvider::GUARD_ADMIN : AuthServiceProvider::GUARD_WEB;

        return redirect(RouteServiceProvider::homePathFor($guard));
    }
}
