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

class PanitiaDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_panitia_only_sees_and_manages_their_own_events(): void
    {
        $panitiaA = User::factory()->create([
            'name' => 'Panitia BEM Universitas',
            'role' => UserRole::PANITIA,
            'nim' => null,
        ]);
        $panitiaB = User::factory()->create([
            'name' => 'Panitia BEM Fakultas Teknik',
            'role' => UserRole::PANITIA,
            'nim' => null,
        ]);

        Sanctum::actingAs($panitiaA);
        $eventAId = $this->postJson('/api/events', [
            'title' => 'Konser BEM Universitas',
            'event_date' => now()->addDays(10)->toDateTimeString(),
            'location' => 'Auditorium Utama',
            'total_quota' => 20,
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $panitiaA->id)
            ->assertJsonPath('data.organizer_name', 'Panitia BEM Universitas')
            ->json('data.id');

        Sanctum::actingAs($panitiaB);
        $eventBId = $this->postJson('/api/events', [
            'title' => 'Workshop Fakultas Teknik',
            'event_date' => now()->addDays(12)->toDateTimeString(),
            'location' => 'Gedung Teknik',
            'total_quota' => 30,
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $panitiaB->id)
            ->json('data.id');

        // Dashboard Panitia A hanya melihat event milik Panitia A
        Sanctum::actingAs($panitiaA);
        $this->getJson('/api/panitia/events')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $eventAId);

        // Panitia A dilarang mengubah, melihat peserta, atau export CSV event milik Panitia B (403)
        $this->putJson("/api/events/{$eventBId}", ['total_quota' => 50])
            ->assertForbidden();

        $this->getJson("/api/events/{$eventBId}/tickets")
            ->assertForbidden();

        $this->get("/api/events/{$eventBId}/export-csv", ['Accept' => 'application/json'])
            ->assertForbidden();

        // Katalog publik / Mahasiswa tetap menampilkan semua event beserta nama penyelenggara
        $this->getJson('/api/events')
            ->assertOk()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.organizer_name', 'Panitia BEM Universitas')
            ->assertJsonPath('data.items.1.organizer_name', 'Panitia BEM Fakultas Teknik');
    }

    public function test_panitia_cannot_check_in_ticket_belonging_to_another_panitia_event(): void
    {
        $panitiaA = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $panitiaB = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $eventB = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitiaB->id,
            'user_id' => $panitiaB->id,
        ]);

        Sanctum::actingAs($mahasiswa);
        $ticketCode = $this->postJson("/api/events/{$eventB->id}/claim")
            ->assertCreated()
            ->json('data.ticket_code');

        // Panitia A mencoba scan tiket milik event Panitia B -> 403 Forbidden
        Sanctum::actingAs($panitiaA);
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');

        // Pastikan status tiket masih CLAIMED
        $this->assertDatabaseHas('tickets', [
            'ticket_code' => $ticketCode,
            'status' => TicketStatus::CLAIMED->value,
        ]);

        // Panitia B (pemilik sah) dapat melakukan check-in -> 200 OK
        Sanctum::actingAs($panitiaB);
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertOk()
            ->assertJsonPath('data.status', TicketStatus::CHECKED_IN->value);
    }
}
