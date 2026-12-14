<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out accounts that an administrator has blocked, on either guard.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach (['web', 'admin'] as $guard) {
            $user = Auth::guard($guard)->user();

            if ($user && $user->is_active === false) {
                Auth::guard($guard)->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route($guard === 'admin' ? 'admin.login' : 'login')
                    ->withErrors(['email' => 'Your account has been blocked. Please contact support.']);
            }
        }

        return $next($request);
    }
}
