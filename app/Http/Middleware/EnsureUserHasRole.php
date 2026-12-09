<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        // allow passing multiple roles separated by |, e.g. "admin|owner"
        $roles = explode('|', $role);

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Não tem permissão para realizar esta ação.');
        }

        return $next($request);
    }
}
