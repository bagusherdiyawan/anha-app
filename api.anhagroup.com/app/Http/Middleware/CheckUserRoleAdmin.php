<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserRoleAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_active && $user->role === 'admin') {
            return $next($request);
        }

        if ($user && !$user->is_active) {
            return response()->json(['success' => false, 'message' => 'Akun Anda tidak aktif.'], 403);
        }

        return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin untuk mengakses sumber daya [admin].'], 403);
    }
}