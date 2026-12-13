<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When solvencia.require_two_factor is on (D-06, NFR-03), the second factor is checked per session: the user must have TOTP
 * confirmed and this very session must have passed a TOTP challenge or the confirmation itself
 * (MarkSecondFactorPassed sets the flag). Someone who already confirmed TOTP is still challenged at sign-in by Fortify.
 */
final class EnsureTwoFactorConfirmed
{
    public const SESSION_KEY = 'auth.second_factor_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null || ! config('solvencia.require_two_factor')) {
            return $next($request);
        }

        if (! $user->hasConfirmedTwoFactor()) {
            return $this->deny('Activa tu segundo factor para continuar.', 'two_factor_required');
        }

        if (! $request->hasSession() || ! $request->session()->has(self::SESSION_KEY)) {
            return $this->deny('Confirma tu código para continuar.', 'two_factor_challenge_required');
        }

        return $next($request);
    }

    private function deny(string $message, string $code): Response
    {
        return response()->json(['message' => $message, 'code' => $code], Response::HTTP_FORBIDDEN);
    }
}
