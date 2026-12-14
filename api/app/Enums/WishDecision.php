<?php

namespace App\Enums;

enum WishDecision: string
{
    case Bought = 'bought';
    case Discarded = 'discarded';
    case SetAside = 'set_aside';
}
