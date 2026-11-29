<?php

namespace App\Http\Middleware;

use Closure;

class PrivateAccountResponse
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        // Every Blade page may include account-specific notebook data.
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        return $response;
    }
}
