<?php

namespace App\Http\Middleware;

use App\Models\Category;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class Storefront
{
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('departments', fn () => Category::navigation());

        return $next($request);
    }
}
