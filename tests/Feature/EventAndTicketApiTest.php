<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventAndTicketApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_panitia_can_create_event_with_available_quota_equal_to_total_quota(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        Sanctum::actingAs($panitia);

        $response = $this->postJson('/api/events', [
            'title' => 'Seminar Arsitektur Laravel',
            'description' => 'Membahas 3-Tier & Pessimistic Locking.',
            'event_date' => now()->addDays(7)->toDateTimeString(),
            'location' => 'Aula Fakultas Ilmu Komputer',
            'total_quota' => 50,
            'price' => 25000,
            'payment_info' => 'BCA 1234567890 a.n. BEM Fakultas',
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.total_quota', 50)
            ->assertJsonPath('data.available_quota', 50)
            ->assertJsonPath('data.claimed_count', 0)
            ->assertJsonPath('data.price', 25000)
            ->assertJsonPath('data.price_formatted', 'Rp 25.000')
            ->assertJsonPath('data.is_free', false)
            ->assertJsonPath('data.status', EventStatus::PUBLISHED->value);

        $this->assertDatabaseHas('events', [
            'title' => 'Seminar Arsitektur Laravel',
            'total_quota' => 50,
            'available_quota' => 50,
            'price' => 25000,
            'created_by' => $panitia->id,
        ]);
    }

    public function test_panitia_can_create_free_event_and_price_defaults_to_zero(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        Sanctum::actingAs($panitia);

        $response = $this->postJson('/api/events', [
            'title' => 'Workshop Gratis',
            'description' => 'Event tanpa biaya masuk.',
            'event_date' => now()->addDays(7)->toDateTimeString(),
            'location' => 'Aula Kampus',
            'total_quota' => 30,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.price', 0)
            ->assertJsonPath('data.price_formatted', 'GRATIS')
            ->assertJsonPath('data.is_free', true);

        $this->assertDatabaseHas('events', [
            'title' => 'Workshop Gratis',
            'price' => 0,
        ]);
    }

    public function test_mahasiswa_cannot_create_event_or_check_in_ticket(): void
    {
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);
        Sanctum::actingAs($mahasiswa);

        $this->postJson('/api/events', [
            'title' => 'Illegal Event',
            'event_date' => now()->addDays(5)->toDateTimeString(),
            'location' => 'Kampus',
            'total_quota' => 10,
        ])->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');

        $this->postJson('/api/tickets/check-in', [
            'ticket_code' => 'EVT-DUMMY',
        ])->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');
    }

    public function test_mahasiswa_can_claim_ticket_and_duplicate_or_sold_out_returns_409(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $event = Event::factory()->create([
            'total_quota' => 1,
            'available_quota' => 1,
            'created_by' => $panitia->id,
        ]);

        $mahasiswa1 = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $mahasiswa2 = User::factory()->create(['role' => UserRole::MAHASISWA]);

        // Mahasiswa 1 klaim sukses (201)
        Sanctum::actingAs($mahasiswa1);
        $claim1 = $this->postJson("/api/events/{$event->id}/claim");
        $claim1->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', TicketStatus::CLAIMED->value)
            ->assertJsonPath('data.event.available_quota', 0);

        // Mahasiswa 1 klaim ulang -> 409 Conflict (DUPLICATE_TICKET_CLAIM)
        $this->postJson("/api/events/{$event->id}/claim")
            ->assertConflict()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'DUPLICATE_TICKET_CLAIM');

        // Mahasiswa 1 melihat my-tickets
        $this->getJson('/api/my-tickets')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data');

        // Mahasiswa 2 klaim saat kuota habis -> 409 Conflict (QUOTA_EXHAUSTED)
        Sanctum::actingAs($mahasiswa2);
        $this->postJson("/api/events/{$event->id}/claim")
            ->assertConflict()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'QUOTA_EXHAUSTED');

        $this->assertSame(0, $event->fresh()->available_quota);
    }

    public function test_panitia_cannot_reduce_total_quota_below_claimed_count(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 3, // 2 tiket sudah diklaim
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($panitia);

        $this->putJson("/api/events/{$event->id}", ['total_quota' => 1])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'INVALID_QUOTA_ADJUSTMENT');

        $this->putJson("/api/events/{$event->id}", ['total_quota' => 10])
            ->assertOk()
            ->assertJsonPath('data.total_quota', 10)
            ->assertJsonPath('data.available_quota', 8);
    }

    public function test_panitia_can_check_in_once_and_rescan_or_unknown_is_rejected(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswa);
        $ticketCode = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.ticket_code');

        Sanctum::actingAs($panitia);

        // Scan pertama -> 200 OK
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', TicketStatus::CHECKED_IN->value);

        // Scan ulang -> 409 Conflict
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertConflict()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'TICKET_ALREADY_CHECKED_IN');

        // Kode QR tidak valid -> 404 Not Found
        $this->postJson('/api/tickets/check-in', ['ticket_code' => 'EVT-NOT-EXISTS'])
            ->assertNotFound()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'TICKET_NOT_FOUND');
    }
}
