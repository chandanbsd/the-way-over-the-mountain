<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        // Behind a reverse proxy that terminates HTTPS the app itself sees plain http. Signed links
        // (email confirmation, password reset) must still be generated as https, or they fail.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // The Manage area: approved organizers and admins.
        Gate::define('access-manage', fn (User $user) => $user->isStaff() && $user->isApproved());

        // Group settings: approved admins only.
        Gate::define('edit-group', fn (User $user) => $user->isAdmin() && $user->isApproved());
    }
}
