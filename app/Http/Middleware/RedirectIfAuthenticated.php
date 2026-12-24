<?php

namespace App\Http\Middleware;

use App\Providers\AuthServiceProvider;
use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ルートが渡すガードにかかわらず、admin・web の両方を確かめる（D26）
        $guard = AuthServiceProvider::findLoggedInGuard();

        if ($guard !== null) {
            return redirect(RouteServiceProvider::homePathFor($guard));
        }

        return $next($request);
    }
}
