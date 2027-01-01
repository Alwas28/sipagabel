<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }

        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin() && $user->isApproved());

        // Main data decides what ends up in publications, so a role permission is not enough.
        Gate::define('open-main-data', fn (User $user): bool => $user->isAdmin() && $user->isApproved());

        // Archive access can also be granted to a single account.
        Gate::define('view-archive', fn (User $user): bool => $user->canViewArchive());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // A whole class often shares one address, so this only stops obvious abuse.
        RateLimiter::for('respondents', fn (Request $request) => Limit::perMinute(600)->by($request->ip()));

        RateLimiter::for('account-forms', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
