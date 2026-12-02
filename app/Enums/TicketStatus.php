<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketStatus: string
{
    case PENDING_VERIFICATION = 'PENDING_VERIFICATION';
    case CLAIMED = 'CLAIMED';
    case CHECKED_IN = 'CHECKED_IN';
    case CANCELLED = 'CANCELLED';
    case REJECTED = 'REJECTED';
}
