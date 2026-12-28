<?php

namespace App\Http\Controllers;

use App\Providers\AuthServiceProvider;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;

class HomeController extends Controller
{
    /**
     * ログインしている側の最初の画面へ移す（D22）
     *
     * @return RedirectResponse  未ログインならログイン画面へ移す
     */
    public function redirect(): RedirectResponse
    {
        $guard = AuthServiceProvider::findLoggedInGuard();

        if ($guard === null) {
            return redirect()->route('login');
        }

        return redirect(RouteServiceProvider::homePathFor($guard));
    }
}
