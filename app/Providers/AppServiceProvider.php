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

        Gate::define('manage-roles', fn (User $user): bool => $user->isAdmin() && $user->isApproved());
        Gate::define('view-archive', fn (User $user): bool => $user->canViewArchive());
        Gate::define('manage-instruments', fn (User $user): bool => $user->isAdmin() && $user->isApproved());
        Gate::define('view-activity-log', fn (User $user): bool => $user->isAdmin() && $user->isApproved());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        RateLimiter::for('account-forms', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
