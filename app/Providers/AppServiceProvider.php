<?php

namespace App\Providers;

use App\Enums\AdminRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::bind('entry', function (string $id, $route) {
            $model = $route->named('admin.categories.*') ? Category::class : Brand::class;

            return $model::findOrFail($id);
        });

        Gate::define('access-admin', fn (User $user) => $user->active && $user->admin_role !== null);

        $adminOnly = fn (User $user) => $user->active && $user->admin_role === AdminRole::Admin;
        Gate::define('edit-product', fn (User $user, Product $product) => $adminOnly($user)
            || ($user->can('access-admin') && $product->status === 'draft'));
        Gate::define('edit-catalog-entries', fn (User $user) => $user->can('access-admin'));
        Gate::define('change-catalog-status', $adminOnly);
        Gate::define('manage-attributes', $adminOnly);
        Gate::define('move-category', $adminOnly);
        Gate::define('delete-catalog-entry', $adminOnly);

        Gate::define('manage-users', $adminOnly);
        Gate::define('manage-permissions', $adminOnly);
        Gate::define('view-audit-log', $adminOnly);
    }
}
