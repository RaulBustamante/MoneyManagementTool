<?php

namespace App\Enums;

enum ScheduledPaymentStatus: string
{
    case Pending = 'pending';
    case Partial = 'partial';
    case Paid = 'paid';
}
