<?php

declare(strict_types=1);

namespace App\Enums;

enum WaitlistStatus: string
{
    case WAITING = 'WAITING';
    case PROMOTED = 'PROMOTED';
    case CANCELLED = 'CANCELLED';
}
