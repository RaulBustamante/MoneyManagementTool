<?php

namespace App\Http\Requests;

use App\Rules\PushEndpoint;
use Illuminate\Foundation\Http\FormRequest;

/** What the browser hands over when someone accepts notices on a device. */
final class PushSubscriptionRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:1000', new PushEndpoint],
            'keys.p256dh' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{80,100}=*$/'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{16,40}=*$/'],
        ];
    }
}
