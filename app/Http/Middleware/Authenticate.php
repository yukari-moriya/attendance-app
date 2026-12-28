<?php

namespace App\Http\Middleware;

use App\Providers\AuthServiceProvider;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Handle an unauthenticated user.
     *
     * @param  Request  $request
     * @param  array<int, string|null>  $guards
     *
     * @throws AuthenticationException
     */
    protected function unauthenticated(mixed $request, array $guards): void
    {
        // ここに来るのは求めるガードでログインしていないときなので、ログインしていれば、もう一方の側にいる（D22）
        abort_if(AuthServiceProvider::findLoggedInGuard() !== null, 403);

        $routeName = $guards === [AuthServiceProvider::GUARD_ADMIN] ? 'admin.login' : 'login';

        throw new AuthenticationException(
            'Unauthenticated.', $guards, $request->expectsJson() ? null : route($routeName)
        );
    }
}
