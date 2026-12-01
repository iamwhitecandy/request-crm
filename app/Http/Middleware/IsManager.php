<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsManager
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->user()->is_manager && !auth()->user()->is_admin) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Доступ запрещен. Требуются права менеджера.',
                ], 403);
            }

            abort(403);
        }

        return $next($request);
    }
}
