<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Financial data needs a second factor (D-06, NFR-03): until TOTP is confirmed, the API answers 403.
 */
final class EnsureTwoFactorConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null && ! $user->hasConfirmedTwoFactor()) {
            return response()->json([
                'message' => 'Activa tu segundo factor para continuar.',
                'code' => 'two_factor_required',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
