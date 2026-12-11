<?php

namespace App\Services\Transactions;

use DomainException;

final class InvalidTransaction extends DomainException
{
    public static function unbalanced(int $sumMxnCents): self
    {
        return new self("Postings must add up to zero in MXN; they add up to {$sumMxnCents} cents.");
    }

    public static function conflictingReplay(string $clientUuid): self
    {
        return new self("The client uuid {$clientUuid} was already used for a different transaction.");
    }
}
