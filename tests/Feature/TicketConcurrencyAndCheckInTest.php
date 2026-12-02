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
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketConcurrencyAndCheckInTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_claim_succeeds_and_decrements_available_quota_accurately(): void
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

        $response = $this->postJson("/api/events/{$event->id}/claim");

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', TicketStatus::CLAIMED->value)
            ->assertJsonPath('data.event.available_quota', 4);

        $this->assertSame(4, $event->fresh()->available_quota);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_duplicate_claim_by_same_mahasiswa_is_rejected_with_409(): void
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

        $this->postJson("/api/events/{$event->id}/claim")->assertCreated();

        $this->postJson("/api/events/{$event->id}/claim")
            ->assertConflict()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'DUPLICATE_TICKET_CLAIM');

        $this->assertSame(4, $event->fresh()->available_quota);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_claim_when_available_quota_is_zero_is_rejected_with_409_and_never_negative(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        $students = User::factory()->count(20)->create(['role' => UserRole::MAHASISWA]);

        $successCount = 0;
        $conflictCount = 0;

        foreach ($students as $student) {
            Sanctum::actingAs($student);
            $res = $this->postJson("/api/events/{$event->id}/claim");

            if ($res->status() === 201) {
                $successCount++;
            } elseif ($res->status() === 409) {
                $conflictCount++;
            }
        }

        $this->assertSame(5, $successCount);
        $this->assertSame(15, $conflictCount);
        $this->assertSame(0, $event->fresh()->available_quota);
        $this->assertSame(5, Ticket::query()->where('event_id', $event->id)->count());
    }

    public function test_qr_check_in_succeeds_once_and_rejects_second_scan_with_409(): void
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
        $ticketCode = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.ticket_code');

        Sanctum::actingAs($panitia);

        // Scan pertama -> 200 OK & status CHECKED_IN
        $firstScan = $this->postJson('/api/tickets/check-in', [
            'ticket_code' => $ticketCode,
        ]);

        $firstScan->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', TicketStatus::CHECKED_IN->value);

        $this->assertNotNull($firstScan->json('data.checked_in_at'));

        // Scan kedua pada tiket yang sama -> 409 Conflict
        $this->postJson('/api/tickets/check-in', [
            'ticket_code' => $ticketCode,
        ])->assertConflict()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'TICKET_ALREADY_CHECKED_IN');
    }

    public function test_mahasiswa_can_cancel_claimed_ticket_restore_quota_and_reclaim(): void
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
        $ticketId = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.id');

        $this->assertSame(4, $event->fresh()->available_quota);

        // Batalkan tiket CLAIMED -> 200 OK & kuota kembali jadi 5
        $this->postJson("/api/tickets/{$ticketId}/cancel")
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'CANCELLED')
            ->assertJsonPath('data.event.available_quota', 5);

        $this->assertSame(5, $event->fresh()->available_quota);
        $this->assertDatabaseMissing('tickets', ['id' => $ticketId]);

        // Mahasiswa dapat mengklaim ulang event yang sama
        $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->assertJsonPath('data.event.available_quota', 4);
    }

    public function test_cancel_checked_in_ticket_is_rejected_with_409_and_other_student_with_403(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $mahasiswa1 = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $mahasiswa2 = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswa1);
        $claim = $this->postJson("/api/events/{$event->id}/claim")->assertCreated();
        $ticketId = $claim->json('data.id');
        $ticketCode = $claim->json('data.ticket_code');

        // Mahasiswa 2 tidak boleh membatalkan tiket Mahasiswa 1 (IDOR -> 403)
        Sanctum::actingAs($mahasiswa2);
        $this->postJson("/api/tickets/{$ticketId}/cancel")
            ->assertForbidden()
            ->assertJsonPath('status', 'error');

        // Panitia check-in tiket Mahasiswa 1
        Sanctum::actingAs($panitia);
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])->assertOk();

        // Mahasiswa 1 mencoba membatalkan tiket yang sudah CHECKED_IN -> 409 Conflict
        Sanctum::actingAs($mahasiswa1);
        $this->postJson("/api/tickets/{$ticketId}/cancel")
            ->assertConflict()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'TICKET_CANNOT_BE_CANCELLED');

        $this->assertSame(4, $event->fresh()->available_quota);
    }

    public function test_panitia_can_export_event_participants_csv_and_mahasiswa_is_forbidden(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $mahasiswa = User::factory()->create([
            'name' => 'Siti Rahma',
            'email' => 'siti@kampus.ac.id',
            'university' => 'Universitas Nusantara',
            'nim' => '20260123',
            'phone' => '081234560123',
            'role' => UserRole::MAHASISWA,
        ]);
        $event = Event::factory()->create([
            'title' => 'Seminar Nasional',
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswa);
        $ticketCode = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.ticket_code');

        // Mahasiswa tidak boleh export CSV -> 403
        $this->get("/api/events/{$event->id}/export-csv", ['Accept' => 'application/json'])
            ->assertForbidden();

        // Panitia export CSV -> 200 OK & isi CSV valid
        Sanctum::actingAs($panitia);
        $response = $this->get("/api/events/{$event->id}/export-csv");

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $csvContent = $response->streamedContent();

        $this->assertStringContainsString('No,"Nama Mahasiswa","Asal Universitas",NIM,Email,"Nomor HP","Kode Tiket","Status Kehadiran","Waktu Check-In"', $csvContent);
        $this->assertStringContainsString('Siti Rahma', $csvContent);
        $this->assertStringContainsString('Universitas Nusantara', $csvContent);
        $this->assertStringContainsString('20260123', $csvContent);
        $this->assertStringContainsString('siti@kampus.ac.id', $csvContent);
        $this->assertStringContainsString('081234560123', $csvContent);
        $this->assertStringContainsString($ticketCode, $csvContent);
        $this->assertStringContainsString('Belum Check-In', $csvContent);
    }

    public function test_event_catalog_supports_search_ticket_type_and_quota_status_filters(): void
    {
        $panitia = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);

        Event::factory()->create([
            'title' => 'Konser Gratis Kampus',
            'location' => 'Lapangan Utama',
            'price' => 0,
            'total_quota' => 10,
            'available_quota' => 10,
            'created_by' => $panitia->id,
        ]);

        Event::factory()->create([
            'title' => 'Workshop Berbayar AI',
            'location' => 'Lab Informatika',
            'price' => 50000,
            'total_quota' => 20,
            'available_quota' => 15,
            'created_by' => $panitia->id,
        ]);

        Event::factory()->create([
            'title' => 'Konser Penuh',
            'location' => 'Auditorium',
            'price' => 0,
            'total_quota' => 5,
            'available_quota' => 0,
            'created_by' => $panitia->id,
        ]);

        // Filter jenis tiket: Gratis
        $this->getJson('/api/events?ticket_type=free')
            ->assertOk()
            ->assertJsonCount(2, 'data.items');

        // Filter jenis tiket: Berbayar
        $this->getJson('/api/events?ticket_type=paid')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.title', 'Workshop Berbayar AI');

        // Filter kuota tersedia saja
        $this->getJson('/api/events?quota_status=available')
            ->assertOk()
            ->assertJsonCount(2, 'data.items');

        // Kombinasi pencarian + gratis + tersedia
        $this->getJson('/api/events?search=Konser&ticket_type=free&quota_status=available')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.title', 'Konser Gratis Kampus');
    }
}
