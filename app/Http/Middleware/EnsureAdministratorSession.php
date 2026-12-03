<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministratorSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');
        $administrator = $guard->user();

        if (! $administrator->active || $request->session()->get('admin.session_version') !== $administrator->session_version) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('admin.login');
        }

        if ($administrator->must_change_password && ! $request->routeIs('admin.profile', 'admin.profile.password', 'admin.logout')) {
            return redirect()->route('admin.profile')
                ->with('status', 'Set your own password to finish activating your account.');
        }

        return $next($request);
    }
}
