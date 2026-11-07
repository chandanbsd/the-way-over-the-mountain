<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends anyone who must change their password (the seeded admin) to the change-password
 * page, and lets them do nothing else except log out.
 */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && ! $request->routeIs('account.password', 'logout', '*livewire*')) {
            return redirect()->route('account.password');
        }

        return $next($request);
    }
}
