<?php

namespace App\Services\Transactions;

/**
 * The same client uuid arrived with different content: the first version stays and the caller decides.
 */
final class ConflictingReplay extends InvalidTransaction
{
    public function __construct(string $clientUuid)
    {
        parent::__construct("The client uuid {$clientUuid} was already used for a different transaction.");
    }
}
