<?php

use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\Admin\CatalogDirectoryController;
use App\Http\Controllers\Admin\CatalogHealthController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\AdminAccess;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\Storefront;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'redirect']);
Route::pattern('language', implode('|', array_keys(SetLocale::LOCALES)));

Route::prefix('{language}')->middleware(SetLocale::class)->group(function () {
    Route::middleware(Storefront::class)->group(function () {
        Route::get('/', [HomeController::class, 'show'])->name('home');
        Route::get('/products/{slug}', ProductController::class)->name('products.show');
        Route::get('/catalog/{category?}', CatalogController::class)
            ->where('category', '[a-z0-9-]+')->name('catalog');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware(AdminAccess::class.':guest')->group(function () {
            Route::get('login', [SessionController::class, 'create'])->name('login');
            Route::post('login', [SessionController::class, 'store'])->name('login.store');
        });

        Route::middleware(AdminAccess::class)->group(function () {
            Route::get('/', AdminHomeController::class)->name('home');
            Route::get('catalog-health', CatalogHealthController::class)->name('catalog-health');
            foreach (['brands', 'categories'] as $directory) {
                Route::prefix($directory)->name($directory.'.')->controller(CatalogDirectoryController::class)
                    ->where(['entry' => '[1-9][0-9]{0,17}'])->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::get('create', 'form')->name('create');
                        Route::post('/', 'store')->name('store');
                        Route::get('{entry}', 'form')->name('show');
                        Route::get('{entry}/edit', 'form')->name('edit');
                        Route::get('{entry}/impact', 'preview')->name('impact');
                        Route::put('{entry}', 'change')->name('update');
                        Route::patch('{entry}/status', 'change')->name('status');
                        Route::delete('{entry}', 'change')->name('destroy');
                    });
            }
            Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
        });
    });
});
