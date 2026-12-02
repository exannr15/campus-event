<?php

declare(strict_types=1);

namespace App\Policies;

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

    public function viewParticipants(User $user, Event $event): bool
    {
        return $user->isPanitia() && (int) $event->user_id === (int) $user->id;
    }

    public function exportParticipants(User $user, Event $event): bool
    {
        return $user->isPanitia() && (int) $event->user_id === (int) $user->id;
    }

    public function checkIn(User $user, Event $event): bool
    {
        return $user->isPanitia() && (int) $event->user_id === (int) $user->id;
    }
}
