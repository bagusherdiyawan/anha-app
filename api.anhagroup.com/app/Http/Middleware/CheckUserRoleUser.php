<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Closure;

class CheckUserRoleUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_active && in_array($user->role, ['ritel', 'grosir', 'admin'], true)) {
            return $next($request);
        }

        if ($user && !$user->is_active) {
            return response()->json(['success' => false, 'message' => 'Akun Anda tidak aktif.'], 403);
        }

        return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin untuk mengakses sumber daya [user]'], 403);
    }
}
