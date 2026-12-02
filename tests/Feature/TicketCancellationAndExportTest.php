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

class TicketCancellationAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_can_cancel_claimed_ticket_and_quota_is_restored(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswa);

        $claimResponse = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->assertJsonPath('data.event.available_quota', 4);

        $ticketId = (int) $claimResponse->json('data.id');

        $this->assertSame(4, $event->fresh()->available_quota);

        $this->postJson("/api/tickets/{$ticketId}/cancel")
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSame(5, $event->fresh()->available_quota);
        $this->assertDatabaseMissing('tickets', ['id' => $ticketId]);
        $this->assertDatabaseCount('tickets', 0);

        // Setelah dibatalkan, mahasiswa dapat mengklaim ulang tiket event yang sama.
        $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->assertJsonPath('data.status', TicketStatus::CLAIMED->value)
            ->assertJsonPath('data.event.available_quota', 4);

        $this->assertSame(4, $event->fresh()->available_quota);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_cancel_checked_in_ticket_is_rejected_with_409(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswa);

        $claimResponse = $this->postJson("/api/events/{$event->id}/claim")->assertCreated();
        $ticketId = (int) $claimResponse->json('data.id');
        $ticketCode = $claimResponse->json('data.ticket_code');

        Sanctum::actingAs($panitia);
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])->assertOk();

        Sanctum::actingAs($mahasiswa);

        $this->postJson("/api/tickets/{$ticketId}/cancel")
            ->assertConflict()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'TICKET_CANNOT_BE_CANCELLED');

        $this->assertSame(4, $event->fresh()->available_quota);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticketId,
            'status' => TicketStatus::CHECKED_IN->value,
        ]);
    }

    public function test_mahasiswa_cannot_cancel_ticket_owned_by_another_student(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $owner = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $otherStudent = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($owner);
        $ticketId = (int) $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.id');

        Sanctum::actingAs($otherStudent);

        $this->postJson("/api/tickets/{$ticketId}/cancel")
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');

        $this->assertSame(4, $event->fresh()->available_quota);
        $this->assertDatabaseHas('tickets', ['id' => $ticketId]);
    }

    public function test_panitia_can_export_event_participants_as_csv(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $checkedInStudent = User::factory()->create([
            'role' => UserRole::MAHASISWA,
            'name' => 'Budi Santoso',
            'nim' => '20260001',
            'email' => 'budi@gmail.com',
        ]);
        $waitingStudent = User::factory()->create([
            'role' => UserRole::MAHASISWA,
            'name' => 'Siti Aminah',
            'nim' => '20260002',
            'email' => 'siti@gmail.com',
        ]);
        $event = Event::factory()->create([
            'title' => 'Seminar Teknologi Kampus',
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($checkedInStudent);
        $checkedInCode = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.ticket_code');

        Sanctum::actingAs($waitingStudent);
        $waitingCode = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.ticket_code');

        Sanctum::actingAs($panitia);
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $checkedInCode])->assertOk();

        $response = $this->get("/api/events/{$event->id}/export-csv");

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));

        $csv = $response->streamedContent();

        foreach (['No', 'Nama Mahasiswa', 'NIM', 'Email', 'Kode Tiket', 'Status Kehadiran', 'Waktu Check-In'] as $header) {
            $this->assertStringContainsString($header, $csv);
        }

        $this->assertStringContainsString('Budi Santoso', $csv);
        $this->assertStringContainsString('20260001', $csv);
        $this->assertStringContainsString('budi@gmail.com', $csv);
        $this->assertStringContainsString($checkedInCode, $csv);
        $this->assertStringContainsString('Sudah Check-In', $csv);
        $this->assertStringContainsString('Siti Aminah', $csv);
        $this->assertStringContainsString('20260002', $csv);
        $this->assertStringContainsString('siti@gmail.com', $csv);
        $this->assertStringContainsString($waitingCode, $csv);
        $this->assertStringContainsString('Belum Check-In', $csv);
    }

    public function test_mahasiswa_cannot_export_event_participants_as_csv(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswa);

        $this->getJson("/api/events/{$event->id}/export-csv")
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');
    }

    public function test_event_catalog_can_be_searched_and_filtered_by_ticket_type_and_quota(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);

        Event::factory()->create([
            'title' => 'Seminar Gratis Tersedia',
            'location' => 'Auditorium Utama',
            'price' => 0,
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Event::factory()->create([
            'title' => 'Konser Berbayar Tersedia',
            'location' => 'Lapangan Kampus',
            'price' => 50000,
            'total_quota' => 10,
            'available_quota' => 3,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Event::factory()->create([
            'title' => 'Workshop Gratis Habis',
            'location' => 'Ruang Kelas',
            'price' => 0,
            'total_quota' => 10,
            'available_quota' => 0,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        $this->getJson('/api/events?search=Auditorium')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.title', 'Seminar Gratis Tersedia');

        $this->getJson('/api/events?ticket_type=free')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        $this->getJson('/api/events?ticket_type=paid')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.title', 'Konser Berbayar Tersedia');

        $this->getJson('/api/events?quota_status=available')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        $this->getJson('/api/events?ticket_type=free&quota_status=available')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.title', 'Seminar Gratis Tersedia');
    }
}
