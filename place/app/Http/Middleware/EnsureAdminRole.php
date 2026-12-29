<?php

namespace App\Http\Middleware;

use App\Enums\AdminRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin) {
            abort(401);
        }

        if (! $admin->is_active) {
            abort(403);
        }

        $role = $admin->role instanceof AdminRole
            ? $admin->role
            : AdminRole::tryFrom((string) $admin->role);

        if (! $role) {
            abort(403);
        }

        if ($role === AdminRole::SuperAdmin) {
            return $next($request);
        }

        $allowed = array_map(fn (string $value) => AdminRole::tryFrom($value), $roles);

        if (! in_array($role, $allowed, true)) {
            abort(403);
        }

        return $next($request);
    }
}
