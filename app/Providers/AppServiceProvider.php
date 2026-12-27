<?php

namespace App\Providers;

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user) => $user->active && $user->admin_role !== null);

        $adminOnly = fn (User $user) => $user->active && $user->admin_role === AdminRole::Admin;
        Gate::define('manage-users', $adminOnly);
        Gate::define('manage-permissions', $adminOnly);
        Gate::define('view-audit-log', $adminOnly);
    }
}
