<?php

namespace App\Services\Imports;

use App\Enums\AccountNature;
use App\Enums\AccountType;
use App\Enums\CategoryKind;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Ledger;
use App\Models\Posting;
use App\Models\Scopes\OwnedByAuthenticatedUser;
use App\Models\Transaction;
use App\Services\Transactions\ExpenseData;
use App\Services\Transactions\ExpenseService;
use App\Services\Transactions\TransactionComposer;
use App\Services\Transactions\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A bank or card statement brought in as a CSV (IMP-01). Every line says whether it is new, already
 * imported, probably recorded by hand, or already inside the starting balance; only what the person
 * keeps goes in, and the balance of the bank can be set against the app's on the statement's last day.
 */
final class StatementImport
{
    /** A movement recorded by hand can show up this many days earlier or later in the bank. */
    public const MATCH_DAYS = 3;

    private const TYPES = [AccountType::Debit, AccountType::Cash, AccountType::Savings, AccountType::CreditCard];

    public function __construct(
        private readonly ImportKeys $_keys,
        private readonly ExpenseService $_expenses,
        private readonly TransactionComposer $_composer,
        private readonly TransactionService $_transactions,
    ) {}

    /**
     * @param  list<StatementRow>  $rows
     * @return list<array{status: string, match: array{id: int, on: string}|null, category_id: int|null}>
     */
    public function preview(Account $account, array $rows): array
    {
        $this->assertImportable($account);
        $keys = $this->_keys->keys($account->id, $rows);
        $imported = array_flip($this->transactions($account->ledger_id)->whereIn('import_key', $keys)->pluck('import_key')->all());
        $start = $this->startOf($account);
        $suggested = $this->suggestions($account->ledger_id, array_map(fn (StatementRow $row): string => $this->_keys->label($row->description), $rows));
        $candidates = $this->recordedByHand($account, $rows);

        $lines = [];
        foreach ($rows as $index => $row) {
            $status = match (true) {
                $account->type === AccountType::CreditCard && $row->cents > 0 => 'card_credit',
                $start !== null && $row->on <= $start => 'before_start',
                isset($imported[$keys[$index]]) => 'imported',
                default => 'new',
            };
            $match = $status === 'new' ? $this->claim($candidates, $row) : null;
            $lines[] = [
                'status' => $match === null ? $status : 'recorded',
                'match' => $match,
                'category_id' => $suggested[$this->_keys->label($row->description)] ?? null,
            ];
        }

        return $lines;
    }

    /**
     * @param  list<StatementRow>  $rows  the whole file, as previewed; only the ones marked to include go in
     * @return array{imported: int, skipped: int, balance_on: string|null, balance_cents: int|null}
     */
    public function import(Ledger $ledger, Account $account, array $rows, CarbonImmutable $today): array
    {
        $lines = $this->preview($account, $rows);
        $keys = $this->_keys->keys($account->id, $rows);
        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($ledger, $account, $rows, $today, $lines, $keys, &$imported, &$skipped): void {
            foreach ($rows as $index => $row) {
                if (! $row->include) {
                    continue;
                }
                if (! in_array($lines[$index]['status'], ['new', 'recorded'], true)) {
                    $skipped++;

                    continue;
                }
                $transaction = $this->record($ledger, $account, $row, $today);
                $transaction->forceFill(['import_key' => $keys[$index], 'import_label' => $this->_keys->label($row->description)])->saveQuietly();
                $imported++;
            }
        });
        $last = $rows === [] ? null : max(array_map(fn (StatementRow $row): string => $row->on, $rows));

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'balance_on' => $last,
            'balance_cents' => $last === null ? null : $this->naturalOn($account, $last),
        ];
    }

    private function record(Ledger $ledger, Account $account, StatementRow $row, CarbonImmutable $today): Transaction
    {
        $category = $row->category;
        $kind = $row->cents < 0 ? CategoryKind::Expense : CategoryKind::Income;
        if ($category === null || $row->clientUuid === null) {
            throw new \DomainException('Each movement to import needs its category.');
        }
        if ($category->kind !== $kind) {
            throw new \DomainException('The category does not match the movement.');
        }

        return $row->cents < 0
            ? $this->_expenses->record($ledger, new ExpenseData($account, $category, -$row->cents, $row->on, $row->clientUuid, note: $row->description), $today)
            : $this->_transactions->record($this->_composer->income($account, $category, $row->cents, $row->on, $row->description, $row->clientUuid));
    }

    private function assertImportable(Account $account): void
    {
        if ($account->system_key !== null || ! in_array($account->type, self::TYPES, true)) {
            throw new \DomainException('Statements are imported into a bank account or a card.');
        }
    }

    /** The day of the starting balance: what happened until then is already in it. */
    private function startOf(Account $account): ?string
    {
        $start = $this->postings($account)->where('t.type', TransactionType::OpeningBalance->value)->min('t.occurred_on');

        return $start === null ? null : substr((string) $start, 0, 10);
    }

    /**
     * Movements recorded by hand around the statement's days, each one able to match a single line.
     *
     * @param  list<StatementRow>  $rows
     * @return list<array{id: int, on: string, cents: int}>
     */
    private function recordedByHand(Account $account, array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $days = array_map(fn (StatementRow $row): string => $row->on, $rows);
        $from = CarbonImmutable::parse(min($days))->subDays(self::MATCH_DAYS)->toDateString();
        $to = CarbonImmutable::parse(max($days))->addDays(self::MATCH_DAYS)->toDateString();

        return $this->postings($account)
            ->whereNull('t.import_key')
            ->whereNotIn('t.type', [TransactionType::OpeningBalance->value, TransactionType::FxRevaluation->value, TransactionType::Adjustment->value])
            ->whereBetween('t.occurred_on', [$from, $to.' 23:59:59'])
            ->orderBy('t.occurred_on')->orderBy('t.id')
            ->get(['t.id as transaction_id', 't.occurred_on as day', 'postings.amount_cents'])
            ->map(fn (Posting $posting): array => [
                'id' => (int) $posting->getAttribute('transaction_id'),
                'on' => substr((string) $posting->getAttribute('day'), 0, 10),
                'cents' => (int) $posting->getAttribute('amount_cents'),
            ])->all();
    }

    /**
     * The closest hand-recorded movement of the same amount, taken so no other line can match it.
     *
     * @param  list<array{id: int, on: string, cents: int}>  $candidates
     * @return array{id: int, on: string}|null
     */
    private function claim(array &$candidates, StatementRow $row): ?array
    {
        $best = null;
        $bestDays = self::MATCH_DAYS + 1;
        foreach ($candidates as $index => $candidate) {
            $days = abs(CarbonImmutable::parse($candidate['on'])->diffInDays(CarbonImmutable::parse($row->on)));
            if ($candidate['cents'] === $row->cents && $days < $bestDays) {
                $best = $index;
                $bestDays = $days;
            }
        }
        if ($best === null) {
            return null;
        }
        $found = $candidates[$best];
        unset($candidates[$best]);

        return ['id' => $found['id'], 'on' => $found['on']];
    }

    /**
     * The category of the last imported movement with the same description.
     *
     * @param  list<string>  $labels
     * @return array<string, int>
     */
    private function suggestions(int $ledgerId, array $labels): array
    {
        if ($labels === []) {
            return [];
        }

        return $this->transactions($ledgerId)
            ->join('postings as p', 'p.transaction_id', '=', 'transactions.id')
            ->whereNotNull('p.category_id')
            ->whereIn('transactions.import_label', array_values(array_unique($labels)))
            ->orderBy('transactions.occurred_on')->orderBy('transactions.id')
            ->get(['transactions.import_label', 'p.category_id'])
            ->mapWithKeys(fn (Transaction $transaction): array => [
                (string) $transaction->getAttribute('import_label') => (int) $transaction->getAttribute('category_id'),
            ])->all();
    }

    /** What the account had (or owed) at the end of a day, in its own currency. */
    private function naturalOn(Account $account, string $day): int
    {
        $cents = (int) $this->postings($account)->where('t.occurred_on', '<=', $day.' 23:59:59')->sum('postings.amount_cents');

        return $account->type->nature() === AccountNature::Asset ? $cents : -$cents;
    }

    /** @return Builder<Transaction> */
    private function transactions(int $ledgerId): Builder
    {
        return Transaction::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)->valid()->where('transactions.ledger_id', $ledgerId);
    }

    /** @return Builder<Posting> */
    private function postings(Account $account): Builder
    {
        return Posting::query()->withoutGlobalScope(OwnedByAuthenticatedUser::class)
            ->join('transactions as t', 't.id', '=', 'postings.transaction_id')
            ->where('postings.account_id', $account->id)
            ->whereNull('t.voided_at');
    }
}
