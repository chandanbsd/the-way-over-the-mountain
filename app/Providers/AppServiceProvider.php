<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        // The Manage area: approved organizers and admins.
        Gate::define('access-manage', fn (User $user) => $user->isStaff() && $user->isApproved());

        // Group settings: approved admins only.
        Gate::define('edit-group', fn (User $user) => $user->isAdmin() && $user->isApproved());
    }
}
