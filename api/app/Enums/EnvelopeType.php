<?php

namespace App\Enums;

enum EnvelopeType: string
{
    case DebtExtra = 'debt_extra';
    case CardPayment = 'card_payment';
    case Goal = 'goal';
    case Charity = 'charity';
    case Custom = 'custom';
    case Tax = 'tax';

    /** Card and tax envelopes are fed by their own transactions, never by hand (RN-05, NEG-02). */
    public function isManual(): bool
    {
        return $this !== self::CardPayment && $this !== self::Tax;
    }
}
