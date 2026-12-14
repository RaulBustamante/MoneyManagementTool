<?php

namespace App\Http\Requests;

use App\Enums\AllocationDestination;
use App\Support\Money;
use Illuminate\Validation\Validator;

/**
 * Whole percentages that add up to 100 (RN-14).
 */
final class AllocationRulesRequest extends PersonalLedgerRequest
{
    public function rules(): array
    {
        $shares = [];
        foreach (AllocationDestination::cases() as $to) {
            $shares["shares.{$to->value}"] = ['required', 'integer', 'between:0,10000', 'multiple_of:100'];
        }

        return [
            'shares' => ['required', 'array'],
            ...$shares,
            'reserve_account_id' => ['nullable', $this->ownAccount()->where('liquid', 1)->where('for_living', 0)->where('currency', Money::BASE_CURRENCY)],
            'cap_category_id' => ['nullable', $this->ownCategory('expense')],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && array_sum($this->shares()) !== 10000) {
                    $validator->errors()->add('shares', 'Los porcentajes tienen que sumar 100.');
                }
            },
        ];
    }

    /** @return array<string, int> */
    public function shares(): array
    {
        $shares = [];
        foreach (AllocationDestination::cases() as $to) {
            $shares[$to->value] = $this->integer("shares.{$to->value}");
        }

        return $shares;
    }

    public function idOrNull(string $key): ?int
    {
        return $this->filled($key) ? $this->integer($key) : null;
    }
}
