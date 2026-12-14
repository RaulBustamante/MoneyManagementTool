<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * The server calls this address, so it has to be one of the services that deliver notices to browsers and
 * never an address of our own network (SSRF).
 */
final class PushEndpoint implements ValidationRule
{
    private const SERVICES = ['fcm.googleapis.com', '*.push.apple.com', '*.push.services.mozilla.com', '*.notify.windows.com'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = is_string($value) ? parse_url($value) : false;
        $isKnown = is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && ! isset($parts['port'])
            && ! isset($parts['user'])
            && Str::is(self::SERVICES, strtolower($parts['host'] ?? ''));

        if (! $isKnown) {
            $fail('This browser uses a notice service we do not know.')->translate();
        }
    }
}
