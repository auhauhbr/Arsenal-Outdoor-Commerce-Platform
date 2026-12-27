<?php

namespace App\Http\Middleware;

use App\AdminSession;
use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class AdminAccess implements AuthenticatesRequests
{
    public function __construct(private AdminSession $session) {}

    public function handle(Request $request, Closure $next, string $mode = 'protected'): Response
    {
        Auth::shouldUse('admin');
        $user = $request->user();
        $language = $request->route('language');

        if ($user && $user->cannot('access-admin')) {
            $this->session->end($request);

            return to_route('admin.login', $language);
        }

        if ($mode === 'guest') {
            return $user ? to_route('admin.home', $language) : $next($request);
        }

        if (! $user) {
            return to_route('admin.login', $language);
        }

        Inertia::encryptHistory();
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
