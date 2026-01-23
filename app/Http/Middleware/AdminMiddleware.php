<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // user belum login
        $user = $request->user();

        if (!$user) {
            // JSON 401, aman
            return response()->json([
                'message' => 'Unauthorized'
            ], 401);
        }

        // user login tapi bukan admin
        if (!isset($user->role) || $user->role !== 'admin') {
            return response()->json([
                'message' => 'Forbidden. Admin only.'
            ], 403);
        }

        return $next($request);
    }
}
