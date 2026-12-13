<?php

namespace App\Exceptions;

use App\Services\Transactions\ConflictingReplay;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A broken business rule answers 422 with words the person understands. The services speak English to
 * developers; lang/es.json holds what the app shows. A rule without a translation is a bug to look at,
 * so only those reach the log.
 */
final class DomainErrorRenderer
{
    public static function isExpected(\Throwable $e): bool
    {
        return $e instanceof ConflictingReplay || ($e instanceof DomainException && __($e->getMessage()) !== $e->getMessage());
    }

    public function __invoke(DomainException $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }
        if ($e instanceof ConflictingReplay) {
            return response()->json([
                'message' => 'Este movimiento ya se había guardado con otros datos. Revisa Movimientos antes de repetirlo.',
                'code' => 'already_recorded',
            ], Response::HTTP_CONFLICT);
        }

        return response()->json([
            'message' => self::isExpected($e) ? __($e->getMessage()) : 'No se pudo guardar con esos datos. Revísalos e inténtalo otra vez.',
            'code' => 'not_allowed',
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
