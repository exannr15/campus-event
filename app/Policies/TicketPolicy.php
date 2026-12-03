<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\EventOrganizerRole;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isMahasiswa()) {
            return (int) $ticket->user_id === (int) $user->id;
        }

        if ($user->isPanitia() && $ticket->event !== null) {
            return in_array($ticket->event->getOrganizerRoleFor($user), [
                'OWNER',
                EventOrganizerRole::CO_ORGANIZER->value,
                EventOrganizerRole::GATE_SCANNER->value,
            ], true);
        }

        return false;
    }

    public function cancel(User $user, Ticket $ticket): bool
    {
        return $user->isMahasiswa() && (int) $ticket->user_id === (int) $user->id;
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        if (! $user->isMahasiswa() || (int) $ticket->user_id !== (int) $user->id) {
            return false;
        }

        return in_array($ticket->status, [
            TicketStatus::REJECTED,
            TicketStatus::CANCELLED,
        ], true);
    }

    public function checkIn(User $user, Ticket $ticket): bool
    {
        if (! $user->isPanitia() || $ticket->event === null) {
            return false;
        }

        return in_array($ticket->event->getOrganizerRoleFor($user), [
            'OWNER',
            EventOrganizerRole::CO_ORGANIZER->value,
            EventOrganizerRole::GATE_SCANNER->value,
        ], true);
    }

    public function verifyPayment(User $user, Ticket $ticket): bool
    {
        if (! $user->isPanitia() || $ticket->event === null) {
            return false;
        }

        return in_array($ticket->event->getOrganizerRoleFor($user), [
            'OWNER',
            EventOrganizerRole::CO_ORGANIZER->value,
        ], true);
    }
}
