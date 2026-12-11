<?php

namespace App\Enums;

/**
 * Sign convention for postings: assets and expenses grow positive;
 * liabilities, equity and income grow negative.
 */
enum AccountNature: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case Equity = 'equity';
}
