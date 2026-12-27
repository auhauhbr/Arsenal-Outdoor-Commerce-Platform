<?php

namespace App;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

class AdminSession
{
    // Bcrypt reads at most 72 bytes and does not support null bytes.
    public const PASSWORD_FORMAT = 'regex:/\A[^\x00]{1,72}\z/';

    public function attempt(#[\SensitiveParameter] array $credentials, string $ip): ?string
    {
        $credentials['email'] = mb_strtolower($credentials['email']);
        $key = 'admin-login:'.hash('sha256', $credentials['email'].'|'.$ip);
        $network = 'admin-login:ip:'.$ip;

        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($network, 25)) {
            return __('admin.throttled');
        }

        $guard = Auth::guard('admin');
        if (! $guard->attemptWhen($credentials, fn (User $user) => $user->can('access-admin'))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($network, 60);

            return __('admin.failed');
        }

        RateLimiter::clear($key);
        $user = $guard->user();
        $user->last_login_at = now();
        $user->save();

        return null;
    }

    public function end(Request $request): void
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();
    }
}
