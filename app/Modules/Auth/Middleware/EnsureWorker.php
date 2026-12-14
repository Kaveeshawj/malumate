<?php

namespace App\Modules\Auth\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureWorker
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->isWorker()) {
            abort(403, __('You do not have permission to access this page.'));
        }

        return $next($request);
    }
}
