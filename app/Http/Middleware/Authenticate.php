<?php

namespace App\Http\Middleware;

use App\Providers\AuthServiceProvider;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Handle an unauthenticated user.
     */
    protected function unauthenticated($request, array $guards): void
    {
        // ここに来るのは求めるガードでログインしていないときなので、ログインしていれば、もう一方の側にいる（D22）
        abort_if(AuthServiceProvider::findLoggedInGuard() !== null, 403);

        $routeName = $guards === [AuthServiceProvider::GUARD_ADMIN] ? 'admin.login' : 'login';

        throw new AuthenticationException(
            'Unauthenticated.', $guards, $request->expectsJson() ? null : route($routeName)
        );
    }
}
