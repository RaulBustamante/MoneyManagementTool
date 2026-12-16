<?php

namespace App\Http\Requests;

final class ShowStatementsRequest extends LedgerFormRequest
{
    public function rules(): array
    {
        return ['month' => ['nullable', 'date_format:Y-m']];
    }

    /** "YYYY-MM", or null for the current month. */
    public function month(): ?string
    {
        $month = $this->validated('month');

        return is_string($month) ? $month : null;
    }
}
