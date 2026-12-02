<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_code' => 'EVT-'.Str::ulid()->toString(),
            'user_id' => User::factory()->state(['role' => UserRole::MAHASISWA]),
            'event_id' => Event::factory(),
            'status' => TicketStatus::CLAIMED,
            'checked_in_at' => null,
            'checked_in_by' => null,
        ];
    }
}
