<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Models\Category;
use App\Models\Ledger;
use App\Support\UserClock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Base for every write inside a ledger. The route already authorized the ledger and scoped its
 * children; here, every id in the body must belong to that same ledger (NFR-05).
 */
abstract class LedgerFormRequest extends FormRequest
{
    private const MAX_CENTS = 10_000_000_000;

    private const BACKDATING_YEARS = 2;

    public function authorize(): bool
    {
        return true; // the "can:update,ledger" middleware of the route group decides
    }

    public function ledger(): Ledger
    {
        return $this->route('ledger');
    }

    public function today(): CarbonImmutable
    {
        return UserClock::today($this->user());
    }

    public function account(string $key = 'account_id'): Account
    {
        return $this->ledger()->accounts()->findOrFail($this->integer($key));
    }

    public function category(string $key = 'category_id'): Category
    {
        return $this->ledger()->categories()->findOrFail($this->integer($key));
    }

    /** A date the person chose or today in their time zone. */
    public function day(string $key = 'occurred_on'): string
    {
        return $this->input($key) ?? $this->today()->toDateString();
    }

    /** @return list<mixed> */
    protected function money(): array
    {
        return ['integer', 'min:1', 'max:'.self::MAX_CENTS];
    }

    /** @return list<mixed> */
    protected function moneyOrZero(): array
    {
        return ['integer', 'min:0', 'max:'.self::MAX_CENTS];
    }

    /** @return list<mixed> a balance can be below zero, for example an overdraft */
    protected function balance(): array
    {
        return ['integer', 'min:-'.self::MAX_CENTS, 'max:'.self::MAX_CENTS];
    }

    /** @return list<mixed> something that already happened */
    protected function pastDay(): array
    {
        return [
            'nullable', 'date_format:Y-m-d',
            'before_or_equal:'.$this->today()->toDateString(),
            'after_or_equal:'.$this->today()->subYears(self::BACKDATING_YEARS)->toDateString(),
        ];
    }

    /** @return list<mixed> a due date, which can already be late */
    protected function dueDay(): array
    {
        return [
            'date_format:Y-m-d',
            'after_or_equal:'.$this->today()->subYear()->toDateString(),
            'before_or_equal:'.$this->today()->addYears(5)->toDateString(),
        ];
    }

    /** @return list<mixed> the uuid that makes a retry safe */
    protected function clientUuid(): array
    {
        return ['required', 'uuid'];
    }

    protected function ownAccount(): Exists
    {
        return Rule::exists('accounts', 'id')
            ->where('ledger_id', $this->ledger()->id)
            ->whereNull('system_key')->whereNull('archived_at')->whereNull('deleted_at');
    }

    protected function ownCategory(?string $kind = null): Exists
    {
        $rule = Rule::exists('categories', 'id')
            ->where('ledger_id', $this->ledger()->id)
            ->whereNull('system_key')->whereNull('archived_at')->whereNull('deleted_at');

        return $kind === null ? $rule : $rule->where('kind', $kind);
    }

    protected function own(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('ledger_id', $this->ledger()->id)->whereNull('deleted_at');
    }
}
