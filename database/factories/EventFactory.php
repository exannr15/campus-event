<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quota = fake()->numberBetween(10, 100);

        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'event_date' => now()->addDays(fake()->numberBetween(3, 30)),
            'location' => fake()->city(),
            'price' => 0,
            'payment_info' => null,
            'banner_image' => null,
            'total_quota' => $quota,
            'available_quota' => $quota,
            'status' => EventStatus::PUBLISHED,
            'created_by' => User::factory()->state(['role' => UserRole::PANITIA]),
        ];
    }
}
