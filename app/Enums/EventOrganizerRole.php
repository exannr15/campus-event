<?php

declare(strict_types=1);

namespace App\Enums;

enum EventOrganizerRole: string
{
    case CO_ORGANIZER = 'CO_ORGANIZER';
    case GATE_SCANNER = 'GATE_SCANNER';
}
