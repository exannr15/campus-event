<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\EventOrganizerRole;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function update(User $user, Event $event): bool
    {
        return $user->isPanitia() && (int) $event->user_id === (int) $user->id;
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isPanitia() && (int) $event->user_id === (int) $user->id;
    }

    public function manageOrganizers(User $user, Event $event): bool
    {
        return $user->isPanitia() && (int) $event->user_id === (int) $user->id;
    }

    public function verifyPayment(User $user, Event $event): bool
    {
        if (! $user->isPanitia()) {
            return false;
        }

        return in_array($event->getOrganizerRoleFor($user), [
            'OWNER',
            EventOrganizerRole::CO_ORGANIZER->value,
        ], true);
    }

    public function viewParticipants(User $user, Event $event): bool
    {
        if (! $user->isPanitia()) {
            return false;
        }

        return in_array($event->getOrganizerRoleFor($user), [
            'OWNER',
            EventOrganizerRole::CO_ORGANIZER->value,
            EventOrganizerRole::GATE_SCANNER->value,
        ], true);
    }

    public function exportParticipants(User $user, Event $event): bool
    {
        if (! $user->isPanitia()) {
            return false;
        }

        return in_array($event->getOrganizerRoleFor($user), [
            'OWNER',
            EventOrganizerRole::CO_ORGANIZER->value,
        ], true);
    }

    public function checkIn(User $user, Event $event): bool
    {
        if (! $user->isPanitia()) {
            return false;
        }

        return in_array($event->getOrganizerRoleFor($user), [
            'OWNER',
            EventOrganizerRole::CO_ORGANIZER->value,
            EventOrganizerRole::GATE_SCANNER->value,
        ], true);
    }
}
