<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * A phone can lose the answer of a write that did happen. Movements carry their own uuid in the ledger;
 * everything else that adds a record (accounts, debts, commitments, money set aside) sends an
 * Idempotency-Key, and repeating it returns the first answer instead of a second account or a second
 * reserve (RN-01).
 */
final class ReplaySafe
{
    public const HEADER = 'Idempotency-Key';

    private const REMEMBER_HOURS = 24;

    private const LOCK_SECONDS = 20;

    private const WAIT_SECONDS = 5;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header(self::HEADER);
        if (! $request->isMethod('POST') || ! is_string($key) || ! Str::isUuid($key)) {
            return $next($request);
        }

        $name = 'write:'.hash('sha256', implode('|', [$request->user()->id, $request->path(), strtolower($key)]));
        try {
            return Cache::lock("{$name}:lock", self::LOCK_SECONDS)->block(
                self::WAIT_SECONDS,
                fn (): Response => $this->once($name, hash('sha256', $request->getContent()), fn (): Response => $next($request)),
            );
        } catch (LockTimeoutException) {
            return $this->conflict('Todavía se está guardando. Espera un momento.', 'in_progress');
        }
    }

    /**
     * @param  Closure(): Response  $write
     */
    private function once(string $name, string $content, Closure $write): Response
    {
        $first = Cache::get($name);
        if ($first !== null) {
            return $first['content'] === $content
                ? response()->json($first['body'], $first['status'])
                : $this->conflict('Esto ya se había guardado con otros datos. Revísalo antes de repetirlo.', 'already_recorded');
        }

        $response = $write();
        // A rejected write changed nothing, so the person can fix the form and send it again.
        if ($response instanceof JsonResponse && $response->isSuccessful()) {
            Cache::put($name, ['content' => $content, 'status' => $response->getStatusCode(), 'body' => $response->getData(true)], now()->addHours(self::REMEMBER_HOURS));
        }

        return $response;
    }

    private function conflict(string $message, string $code): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], Response::HTTP_CONFLICT);
    }
}
