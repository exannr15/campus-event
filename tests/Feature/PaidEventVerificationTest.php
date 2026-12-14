<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaidEventVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_claiming_paid_event_without_payment_proof_is_rejected_with_422(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Ekonomi',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Seminar Kewirausahaan',
            'price' => 50000,
            'payment_info' => 'BCA 1234567890 a.n. BEM Ekonomi',
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswa);

        $this->postJson("/api/events/{$event->id}/claim")
            ->assertUnprocessable()
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['errors' => ['payment_proof']]);

        $this->assertSame(10, $event->fresh()->available_quota);
    }

    public function test_paid_event_claim_creates_pending_ticket_blocks_checkin_and_allows_owner_approval(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $panitiaOwner = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Ilmu Komputer',
            'nim' => null,
        ]);
        $panitiaOther = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Lain',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Workshop Laravel Enterprise',
            'price' => 75000,
            'payment_info' => 'Mandiri 1122334455 a.n. BEM Fasilkom',
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitiaOwner->id,
            'user_id' => $panitiaOwner->id,
        ]);

        // 1. Mahasiswa klaim event berbayar dengan bukti transfer valid -> 201 PENDING_VERIFICATION & kuota -1
        Sanctum::actingAs($mahasiswa);
        $proofFile = UploadedFile::fake()->create('bukti_transfer.jpg', 200, 'image/jpeg');

        $claim = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => $proofFile,
        ], ['Accept' => 'application/json']);

        $claim->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', TicketStatus::PENDING_VERIFICATION->value);

        $ticketId = $claim->json('data.id');
        $ticketCode = $claim->json('data.ticket_code');
        $storedPath = $claim->json('data.payment_proof');

        $this->assertNotNull($storedPath);
        Storage::disk('local')->assertExists($storedPath);
        Storage::disk('public')->assertMissing($storedPath);
        $this->assertSame(4, $event->fresh()->available_quota);

        // 2. Check-in sebelum diverifikasi -> ditolak HTTP 409 Conflict
        Sanctum::actingAs($panitiaOwner);
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertConflict()
            ->assertJsonPath('errors.code.0', 'TICKET_PAYMENT_NOT_VERIFIED');

        // 3. Panitia lain mencoba menyetujui/menolak pembayaran -> ditolak HTTP 403 Forbidden
        Sanctum::actingAs($panitiaOther);
        $this->postJson("/api/tickets/{$ticketId}/verify-payment", [
            'action' => 'approve',
        ])->assertForbidden();

        // 4. Panitia pemilik event menyetujui pembayaran -> status menjadi CLAIMED & siap check-in
        Sanctum::actingAs($panitiaOwner);
        $this->postJson("/api/tickets/{$ticketId}/verify-payment", [
            'action' => 'approve',
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', TicketStatus::CLAIMED->value);

        // 5. Setelah disetujui, tiket berhasil di-check-in -> 200 OK
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertOk()
            ->assertJsonPath('data.status', TicketStatus::CHECKED_IN->value);
    }

    public function test_panitia_rejecting_payment_sets_status_rejected_and_restores_quota(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Kampus',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Konser Amal Kampus',
            'price' => 30000,
            'payment_info' => 'DANA 081234567890 a.n. Panitia',
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswa);
        $claim = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('transfer.png', 150, 'image/png'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $ticketId = $claim->json('data.id');
        $ticketCode = $claim->json('data.ticket_code');
        $this->assertSame(4, $event->fresh()->available_quota);

        // Panitia menolak pembayaran dengan alasan -> status REJECTED & kuota kembali +1 (jadi 5)
        Sanctum::actingAs($panitia);
        $this->postJson("/api/tickets/{$ticketId}/verify-payment", [
            'action' => 'reject',
            'rejection_reason' => 'Nominal transfer tidak sesuai HTM.',
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', TicketStatus::REJECTED->value)
            ->assertJsonPath('data.rejection_reason', 'Nominal transfer tidak sesuai HTM.');

        $this->assertSame(5, $event->fresh()->available_quota);

        // Tiket REJECTED tidak dapat di-check-in
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertConflict()
            ->assertJsonPath('errors.code.0', 'TICKET_PAYMENT_NOT_VERIFIED');
    }
}
