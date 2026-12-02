<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketWarQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_ticket_war_artisan_command_is_registered(): void
    {
        $this->assertArrayHasKey('demo:ticket-war', Artisan::all());
    }

    public function test_hundred_students_competing_for_five_quota_only_allows_five_winners_without_overselling(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Universitas Nusantara',
            'nim' => null,
        ]);

        $event = Event::factory()->create([
            'title' => 'Ticket War 100 vs 5',
            'price' => 0,
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        $students = User::factory()->count(100)->create([
            'role' => UserRole::MAHASISWA,
        ]);

        $createdCount = 0;
        $conflictCount = 0;
        $otherCount = 0;

        foreach ($students as $student) {
            Sanctum::actingAs($student);
            $response = $this->postJson("/api/events/{$event->id}/claim");

            if ($response->status() === 201) {
                $createdCount++;
            } elseif ($response->status() === 409) {
                $conflictCount++;
            } else {
                $otherCount++;
            }
        }

        $this->assertSame(5, $createdCount);
        $this->assertSame(95, $conflictCount);
        $this->assertSame(0, $otherCount);
        $this->assertSame(0, $event->fresh()->available_quota);
        $this->assertSame(5, Ticket::query()->where('event_id', $event->id)->where('status', TicketStatus::CLAIMED)->count());
    }
}
