<?php

namespace App\Services\Transactions;

use App\Models\Account;
use App\Models\Category;
use App\Services\Fx\FxService;
use App\Services\Ledgers\LedgerDirectory;
use App\Support\Money;

/**
 * Builds posting lines and values them in MXN, with the rate of the day kept in the line (RN-10).
 */
final class PostingFactory
{
    public function __construct(
        private readonly LedgerDirectory $_directory,
        private readonly FxService $_fx,
    ) {}

    /** What an amount of this account is worth in MXN on a date. */
    public function valueInMxn(Account $account, int $cents, string $on): int
    {
        return $this->account($account, $cents, $on)->mxnCents();
    }

    public function account(Account $account, int $cents, string $on): PostingLine
    {
        if ($account->currency === Money::BASE_CURRENCY) {
            return new PostingLine($account->id, null, $cents);
        }

        $quote = $this->_fx->quote($account->currency, $on, $this->_directory->ownerOf($account->ledger_id))
            ?? throw new InvalidTransaction('There is no exchange rate for that currency on that date.');

        return new PostingLine($account->id, null, $cents, $account->currency, $quote->rate, $quote->on, $quote->source, Money::convert($cents, $quote->rate));
    }

    /**
     * Category lines in MXN for amounts given in the account currency, converted at the same rate as the
     * account lines; the last line takes the rounding residue so the transaction adds up to exactly zero.
     *
     * @param  list<PostingLine>  $accountLines
     * @param  list<array{0: Category, 1: int}>  $parts
     * @return list<PostingLine>
     */
    public function categories(array $accountLines, array $parts): array
    {
        $target = -array_sum(array_map(fn (PostingLine $line) => $line->mxnCents(), $accountLines));
        $rate = $accountLines[0]->fxRate;
        $lines = [];
        $assigned = 0;
        $last = count($parts) - 1;
        foreach ($parts as $i => [$category, $cents]) {
            $mxn = $i === $last ? $target - $assigned : Money::convert($cents, $rate);
            $lines[] = new PostingLine(null, $category->id, $mxn);
            $assigned += $mxn;
        }

        return $lines;
    }
}
