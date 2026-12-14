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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RejectedTicketReattemptAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_with_one_rejected_ticket_can_reclaim_or_join_waitlist(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Teknik',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $otherMahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Workshop Cloud Architecture',
            'price' => 50000,
            'payment_info' => 'BCA 1234567890 a.n. BEM FT',
            'total_quota' => 1,
            'available_quota' => 1,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // 1. Percobaan pertama: klaim & ditolak panitia -> kuota kembali ke 1
        Sanctum::actingAs($mahasiswa);
        $firstClaim = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('proof1.jpg', 120, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $firstTicketId = (int) $firstClaim->json('data.id');
        $this->assertSame(0, $event->fresh()->available_quota);

        Sanctum::actingAs($panitia);
        $this->postJson("/api/tickets/{$firstTicketId}/verify-payment", [
            'action' => 'reject',
            'rejection_reason' => 'Foto bukti buram.',
        ])->assertOk()
            ->assertJsonPath('data.status', TicketStatus::REJECTED->value);

        $this->assertSame(1, $event->fresh()->available_quota);

        // 2. Karena baru 1x REJECTED, jika kuota diambil mahasiswa lain hingga 0, mahasiswa masih boleh gabung Waiting List
        Sanctum::actingAs($otherMahasiswa);
        $otherClaim = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('other.jpg', 120, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $otherTicketId = (int) $otherClaim->json('data.id');
        $this->assertSame(0, $event->fresh()->available_quota);

        Sanctum::actingAs($mahasiswa);
        $this->postJson("/api/events/{$event->id}/waitlist")
            ->assertCreated()
            ->assertJsonPath('data.position', 1);

        // Keluar waitlist lalu bebaskan kuota untuk uji klaim ulang langsung
        $this->deleteJson("/api/events/{$event->id}/waitlist")->assertOk();

        Sanctum::actingAs($otherMahasiswa);
        $this->postJson("/api/tickets/{$otherTicketId}/cancel")->assertOk();
        $this->assertSame(1, $event->fresh()->available_quota);

        // 3. Percobaan kedua (klaim ulang langsung) berhasil dengan status PENDING_VERIFICATION
        Sanctum::actingAs($mahasiswa);
        $secondClaim = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('proof2.jpg', 120, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', TicketStatus::PENDING_VERIFICATION->value);

        $this->assertNotSame($firstTicketId, (int) $secondClaim->json('data.id'));
        $this->assertSame(0, $event->fresh()->available_quota);

        // Pastikan /api/my-tickets melaporkan event_rejected_attempts = 1
        $this->getJson('/api/my-tickets')
            ->assertOk()
            ->assertJsonPath('data.0.event_rejected_attempts', 1);
    }

    public function test_mahasiswa_with_two_rejected_tickets_is_blocked_from_reclaim_and_waitlist_even_after_deleting_history(): void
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
            'title' => 'Bootcamp Keamanan Siber',
            'price' => 40000,
            'payment_info' => 'BNI 9876543210 a.n. BEM Kampus',
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // Penolakan #1
        Sanctum::actingAs($mahasiswa);
        $claim1 = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('p1.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $ticket1Id = (int) $claim1->json('data.id');

        Sanctum::actingAs($panitia);
        $this->postJson("/api/tickets/{$ticket1Id}/verify-payment", [
            'action' => 'reject',
            'rejection_reason' => 'Nominal kurang.',
        ])->assertOk();

        // Penolakan #2
        Sanctum::actingAs($mahasiswa);
        $claim2 = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('p2.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $ticket2Id = (int) $claim2->json('data.id');

        Sanctum::actingAs($panitia);
        $this->postJson("/api/tickets/{$ticket2Id}/verify-payment", [
            'action' => 'reject',
            'rejection_reason' => 'Rekening tujuan salah.',
        ])->assertOk();

        $this->assertSame(5, $event->fresh()->available_quota);

        // Percobaan #3 (klaim ulang) wajib ditolak
        Sanctum::actingAs($mahasiswa);
        $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('p3.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertConflict()
            ->assertJsonPath('message', 'Batas maksimal pengajuan ulang (2x) untuk event ini telah tercapai.')
            ->assertJsonPath('errors.code.0', 'MAX_TICKET_ATTEMPTS_EXCEEDED');

        // Pendaftaran Waiting List ketika kuota 0 juga wajib ditolak
        $event->update(['available_quota' => 0]);
        $this->postJson("/api/events/{$event->id}/waitlist")
            ->assertConflict()
            ->assertJsonPath('message', 'Batas maksimal pengajuan ulang (2x) untuk event ini telah tercapai.')
            ->assertJsonPath('errors.code.0', 'MAX_TICKET_ATTEMPTS_EXCEEDED');

        // Hapus riwayat tiket ditolak #1 TIDAK boleh mereset batas 2x percobaan
        $this->deleteJson("/api/tickets/{$ticket1Id}")->assertOk();

        $event->update(['available_quota' => 5]);
        $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('p4.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertConflict()
            ->assertJsonPath('message', 'Batas maksimal pengajuan ulang (2x) untuk event ini telah tercapai.')
            ->assertJsonPath('errors.code.0', 'MAX_TICKET_ATTEMPTS_EXCEEDED');
    }

    public function test_mahasiswa_can_only_delete_own_rejected_or_cancelled_ticket_history(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fasilkom',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $otherMahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Seminar Nasional AI',
            'price' => 25000,
            'payment_info' => 'Mandiri 1122334455',
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        $proofPath = UploadedFile::fake()->create('rejected_proof.jpg', 100, 'image/jpeg')
            ->storeAs('payment_proofs', 'rejected_proof.jpg', 'local');

        $rejectedTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $mahasiswa->id,
            'event_id' => $event->id,
            'status' => TicketStatus::REJECTED,
            'payment_proof' => $proofPath,
            'rejection_reason' => 'Bukti tidak terbaca.',
        ]);

        $cancelledTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $mahasiswa->id,
            'event_id' => $event->id,
            'status' => TicketStatus::CANCELLED,
        ]);

        $pendingTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $mahasiswa->id,
            'event_id' => $event->id,
            'status' => TicketStatus::PENDING_VERIFICATION,
        ]);

        $claimedTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $mahasiswa->id,
            'event_id' => $event->id,
            'status' => TicketStatus::CLAIMED,
        ]);

        $checkedInTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $mahasiswa->id,
            'event_id' => $event->id,
            'status' => TicketStatus::CHECKED_IN,
            'checked_in_at' => now(),
            'checked_in_by' => $panitia->id,
        ]);

        // Mahasiswa lain dilarang menghapus tiket REJECTED milik mahasiswa ini -> 403
        Sanctum::actingAs($otherMahasiswa);
        $this->deleteJson("/api/tickets/{$rejectedTicket->id}")->assertForbidden();

        // Pemilik dilarang menghapus tiket PENDING_VERIFICATION, CLAIMED, atau CHECKED_IN -> 403
        Sanctum::actingAs($mahasiswa);
        $this->deleteJson("/api/tickets/{$pendingTicket->id}")->assertForbidden();
        $this->deleteJson("/api/tickets/{$claimedTicket->id}")->assertForbidden();
        $this->deleteJson("/api/tickets/{$checkedInTicket->id}")->assertForbidden();

        // Pemilik BISA menghapus riwayat tiket REJECTED & CANCELLED -> 200 OK
        $this->deleteJson("/api/tickets/{$rejectedTicket->id}")
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSoftDeleted('tickets', ['id' => $rejectedTicket->id]);
        Storage::disk('local')->assertMissing($proofPath);

        $this->deleteJson("/api/tickets/{$cancelledTicket->id}")
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSoftDeleted('tickets', ['id' => $cancelledTicket->id]);

        // Pastikan keduanya tidak lagi tampil pada /api/my-tickets
        $myTicketsIds = collect($this->getJson('/api/my-tickets')->assertOk()->json('data'))
            ->pluck('id')
            ->all();

        $this->assertNotContains($rejectedTicket->id, $myTicketsIds);
        $this->assertNotContains($cancelledTicket->id, $myTicketsIds);
    }
}
