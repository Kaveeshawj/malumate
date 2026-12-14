<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AddRequestIdToLogs
{
    public function handle(Request $request, Closure $next)
    {
        $requestId = Str::upper(Str::random(6));
        $request->attributes->set('log_request_id', $requestId);

        $user = $request->user();
        $label = 'guest';
        if ($user) {
            $role = $user->role ?? 'user';
            $label = $user->id.'('.$role.')';
        }

        Log::shareContext([
            'req' => $requestId,
            'user' => $label,
        ]);

        $response = $next($request);
        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }
}
