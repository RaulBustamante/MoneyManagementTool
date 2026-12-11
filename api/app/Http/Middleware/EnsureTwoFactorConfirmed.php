<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Financial data needs a second factor (D-06, NFR-03), checked per session: the user must have TOTP
 * confirmed and this very session must have passed a TOTP challenge or the confirmation itself
 * (MarkSecondFactorPassed sets the flag). A password-only session never reads data.
 */
final class EnsureTwoFactorConfirmed
{
    public const SESSION_KEY = 'auth.second_factor_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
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
