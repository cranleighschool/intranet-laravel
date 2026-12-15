<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::before(fn (User $user) => $user->hasRole(Role::SuperAdmin->value) ? true : null);

        Gate::define('access-admin', fn (User $user) => $user->canAccessAdmin());

        // Only super admins (allowed by Gate::before) can change roles and scopes.
        Gate::define('manage-users', fn (User $user) => false);

        // Only super admins can run server tasks such as maintenance mode (Admin → System).
        Gate::define('manage-system', fn (User $user) => false);

        // Generous per-IP limit: the whole school may reach us from a handful of NAT addresses.
        RateLimiter::for('clicks', fn (Request $request) => $request->user()
            ? Limit::perMinute(60)->by('user:'.$request->user()->id)
            : Limit::perMinute(1000)->by('ip:'.$request->ip()));
    }
}
