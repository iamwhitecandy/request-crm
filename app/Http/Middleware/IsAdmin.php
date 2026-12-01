<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->user()->is_admin) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Доступ запрещен. Требуются права администратора.',
                ], 403);
            }

            abort(403);
        }

        return $next($request);
    }
}
