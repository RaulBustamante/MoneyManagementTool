<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateNoticesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'daily_reminder' => ['sometimes', 'boolean'],
            'daily_reminder_at' => ['sometimes', 'string', 'regex:/^(09|1\d|2[01]):[0-5]\d$/'], // notices rest from 22:00 to 09:00
            'notices_by_email' => ['sometimes', 'boolean'],
        ];
    }
}
