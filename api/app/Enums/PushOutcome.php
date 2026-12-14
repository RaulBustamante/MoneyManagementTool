<?php

namespace App\Enums;

enum PushOutcome
{
    case Delivered;
    case Gone; // the person took the permission away or removed the app
    case Failed;
}
