<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LOCALES = ['en' => 'en', 'es' => 'es', 'pt-br' => 'pt-BR'];

    public function handle(Request $request, Closure $next): Response
    {
        $language = $request->route('language');
        $locale = self::LOCALES[$language];
        app()->setLocale($locale);
        Cookie::queue('language', $language, 60 * 24 * 365);
        Inertia::share('locale', $locale);

        return $next($request);
    }
}
