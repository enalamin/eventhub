<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts a route to one or more roles, e.g. middleware('role:admin,super_admin').
 *
 * Signed in users who try to reach another role's area are redirected to their
 * own dashboard instead of seeing an error page.
 */
class RoleGuard
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // The "auth" middleware normally runs first and already redirects guests.
        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'This account has been suspended. Please contact your administrator.',
            ]);
        }

        $allowed = array_map(fn (string $role) => UserRole::from($role), $roles);

        if (! in_array($user->role, $allowed, true)) {
            return redirect()
                ->route($user->role->homeRoute())
                ->with('status', 'You do not have access to that area of the application.');
        }

        return $next($request);
    }
}
