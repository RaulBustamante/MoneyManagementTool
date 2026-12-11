<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Financial data: sessions expire and "remember me" is ignored on the server (NFR-03).
 */
final class DisableRememberMe
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->merge(['remember' => false]);

        return $next($request);
    }
}
