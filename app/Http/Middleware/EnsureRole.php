<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * Penggunaan: ->middleware('role:seller') atau 'role:admin'.
     * Bisa juga multi-role: 'role:buyer,seller'.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $allowed = array_filter(array_map(fn ($r) => UserRole::tryFrom($r)?->value, $roles));

        // Admin selalu diizinkan; selain itu cek daftar role user (multi-role)
        if ($user->isAdmin() || $user->hasRole(...$allowed)) {
            return $next($request);
        }

        return response()->json(['success' => false, 'message' => 'Akses ditolak: role tidak diizinkan.'], 403);
    }
}
