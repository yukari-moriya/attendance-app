<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;

class AuthServiceProvider extends ServiceProvider
{
    public const GUARD_WEB = 'web';

    public const GUARD_ADMIN = 'admin';

    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void {}

    /**
     * ログインしている側のガードを探す
     *
     * @return string|null  GUARD_ADMIN か GUARD_WEB。未ログインなら null
     */
    public static function findLoggedInGuard(): ?string
    {
        return collect([self::GUARD_ADMIN, self::GUARD_WEB])
            ->first(fn (string $guard) => Auth::guard($guard)->check());
    }
}
