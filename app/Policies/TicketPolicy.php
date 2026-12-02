<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isMahasiswa()) {
            return (int) $ticket->user_id === (int) $user->id;
        }

        if ($user->isPanitia()) {
            return (int) $ticket->event?->user_id === (int) $user->id;
        }

        return false;
    }

    public function cancel(User $user, Ticket $ticket): bool
    {
        return $user->isMahasiswa() && (int) $ticket->user_id === (int) $user->id;
    }

    public function checkIn(User $user, Ticket $ticket): bool
    {
        return $user->isPanitia() && (int) $ticket->event?->user_id === (int) $user->id;
    }

    public function verifyPayment(User $user, Ticket $ticket): bool
    {
        return $user->isPanitia() && (int) $ticket->event?->user_id === (int) $user->id;
    }
}
