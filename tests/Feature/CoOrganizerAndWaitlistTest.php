<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EventOrganizerRole;
use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Enums\WaitlistStatus;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoOrganizerAndWaitlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_granular_permissions_for_owner_co_organizer_gate_scanner_and_outsider_panitia(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null, 'organization_name' => 'BEM Utama']);
        $coOrg = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null, 'organization_name' => 'Divisi Keuangan']);
        $scanner = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null, 'organization_name' => 'Tim Gate']);
        $outsider = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null, 'organization_name' => 'BEM Lain']);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Konser Akbar Kampus',
            'price' => 50000,
            'payment_info' => 'BCA 1234567890 a.n. BEM Utama',
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $owner->id,
            'user_id' => $owner->id,
        ]);

        // Owner mengundang CO_ORGANIZER dan GATE_SCANNER
        Sanctum::actingAs($owner);
        $this->postJson("/api/events/{$event->id}/organizers", [
            'email' => $coOrg->email,
            'role' => EventOrganizerRole::CO_ORGANIZER->value,
        ])->assertCreated()->assertJsonPath('data.role', 'CO_ORGANIZER');

        $this->postJson("/api/events/{$event->id}/organizers", [
            'email' => $scanner->email,
            'role' => EventOrganizerRole::GATE_SCANNER->value,
        ])->assertCreated()->assertJsonPath('data.role', 'GATE_SCANNER');

        // Mahasiswa klaim tiket berbayar (PENDING_VERIFICATION)
        Sanctum::actingAs($mahasiswa);
        $claim = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $ticketId = $claim->json('data.id');
        $ticketCode = $claim->json('data.ticket_code');

        // 1. Panitia luar (outsider) tetap ditolak 403 di semua aksi (Anti-IDOR)
        Sanctum::actingAs($outsider);
        $this->getJson("/api/events/{$event->id}/tickets")->assertForbidden();
        $this->postJson("/api/tickets/{$ticketId}/verify-payment", ['action' => 'approve'])->assertForbidden();
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])->assertForbidden();

        // 2. GATE_SCANNER: boleh lihat peserta & melihat event di dashboard, DILARANG verifikasi pembayaran / edit / hapus / kelola tim
        Sanctum::actingAs($scanner);
        $this->getJson('/api/panitia/events')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.my_organizer_role', 'GATE_SCANNER');
        $this->getJson("/api/events/{$event->id}/tickets")->assertOk();
        $this->postJson("/api/tickets/{$ticketId}/verify-payment", ['action' => 'approve'])->assertForbidden();
        $this->putJson("/api/events/{$event->id}", ['total_quota' => 10])->assertForbidden();
        $this->deleteJson("/api/events/{$event->id}")->assertForbidden();
        $this->postJson("/api/events/{$event->id}/organizers", [
            'email' => $outsider->email,
            'role' => EventOrganizerRole::GATE_SCANNER->value,
        ])->assertForbidden();

        // 3. CO_ORGANIZER: boleh verifikasi pembayaran & lihat peserta, DILARANG hapus event atau kelola tim
        Sanctum::actingAs($coOrg);
        $this->getJson('/api/panitia/events')
            ->assertOk()
            ->assertJsonPath('data.items.0.my_organizer_role', 'CO_ORGANIZER');
        $this->deleteJson("/api/events/{$event->id}")->assertForbidden();
        $this->postJson("/api/events/{$event->id}/organizers", [
            'email' => $outsider->email,
            'role' => EventOrganizerRole::GATE_SCANNER->value,
        ])->assertForbidden();
        $this->postJson("/api/tickets/{$ticketId}/verify-payment", ['action' => 'approve'])
            ->assertOk()
            ->assertJsonPath('data.status', TicketStatus::CLAIMED->value);

        // 4. Setelah disetujui CO_ORGANIZER, GATE_SCANNER berhasil melakukan check-in QR -> 200 OK
        Sanctum::actingAs($scanner);
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertOk()
            ->assertJsonPath('data.status', TicketStatus::CHECKED_IN->value);

        // 5. Owner dapat menghapus akses GATE_SCANNER -> setelah dihapus, scanner ditolak 403
        Sanctum::actingAs($owner);
        $this->deleteJson("/api/events/{$event->id}/organizers/{$scanner->id}")->assertOk();

        Sanctum::actingAs($scanner);
        $this->getJson("/api/events/{$event->id}/tickets")->assertForbidden();
    }

    public function test_fifo_waitlist_join_and_auto_promote_on_free_event_cancellation(): void
    {
        $owner = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $student1 = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $student2 = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $student3 = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Seminar Gratis Kuota 1',
            'price' => 0,
            'total_quota' => 1,
            'available_quota' => 1,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $owner->id,
            'user_id' => $owner->id,
        ]);

        // Student 1 mengklaim satu-satunya tiket -> available_quota menjadi 0
        Sanctum::actingAs($student1);
        $ticket1Id = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.id');

        // Student 1 tidak boleh masuk waitlist karena sudah punya tiket aktif
        $this->postJson("/api/events/{$event->id}/waitlist")->assertConflict();

        // Student 2 masuk waitlist -> posisi #1
        Sanctum::actingAs($student2);
        $this->postJson("/api/events/{$event->id}/waitlist")
            ->assertCreated()
            ->assertJsonPath('data.status', WaitlistStatus::WAITING->value)
            ->assertJsonPath('data.position', 1);

        // Student 3 masuk waitlist -> posisi #2
        Sanctum::actingAs($student3);
        $this->postJson("/api/events/{$event->id}/waitlist")
            ->assertCreated()
            ->assertJsonPath('data.status', WaitlistStatus::WAITING->value)
            ->assertJsonPath('data.position', 2);

        // Student 1 membatalkan tiket -> Student 2 (FIFO teratas) otomatis dipromosikan & dapat tiket CLAIMED!
        Sanctum::actingAs($student1);
        $this->postJson("/api/tickets/{$ticket1Id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.promoted_waitlist_user_id', $student2->id)
            ->assertJsonPath('data.event.available_quota', 0);

        // Verifikasi: available_quota tetap 0, Student 2 punya tiket CLAIMED & waitlist PROMOTED, Student 3 naik ke posisi #1
        $this->assertSame(0, $event->fresh()->available_quota);
        $this->assertDatabaseHas('tickets', [
            'event_id' => $event->id,
            'user_id' => $student2->id,
            'status' => TicketStatus::CLAIMED->value,
        ]);
        $this->assertDatabaseHas('event_waitlists', [
            'event_id' => $event->id,
            'user_id' => $student2->id,
            'status' => WaitlistStatus::PROMOTED->value,
        ]);

        Sanctum::actingAs($student3);
        $this->getJson('/api/my-waitlists')
            ->assertOk()
            ->assertJsonPath('data.0.position', 1);

        // Student 3 dapat keluar dari waitlist
        $this->deleteJson("/api/events/{$event->id}/waitlist")->assertOk();
        $this->assertDatabaseMissing('event_waitlists', [
            'event_id' => $event->id,
            'user_id' => $student3->id,
        ]);
    }

    public function test_fifo_waitlist_auto_promotes_paid_event_on_payment_rejection(): void
    {
        Storage::fake('public');

        $owner = User::factory()->create(['role' => UserRole::PANITIA, 'nim' => null]);
        $student1 = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $student2 = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Workshop Berbayar Kuota 1',
            'price' => 50000,
            'payment_info' => 'BCA 1234567890',
            'total_quota' => 1,
            'available_quota' => 1,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $owner->id,
            'user_id' => $owner->id,
        ]);

        // Student 1 upload bukti transfer -> available_quota menjadi 0
        Sanctum::actingAs($student1);
        $ticket1Id = $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('fake.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        // Student 2 masuk waitlist
        Sanctum::actingAs($student2);
        $this->postJson("/api/events/{$event->id}/waitlist")->assertCreated();

        // Owner menolak pembayaran Student 1 -> Student 2 dipromosikan (PROMOTED) & available_quota tetap 0 (slot prioritas)
        Sanctum::actingAs($owner);
        $this->postJson("/api/tickets/{$ticket1Id}/verify-payment", [
            'action' => 'reject',
            'rejection_reason' => 'Bukti palsu',
        ])->assertOk();

        $this->assertSame(0, $event->fresh()->available_quota);
        $this->assertDatabaseHas('event_waitlists', [
            'event_id' => $event->id,
            'user_id' => $student2->id,
            'status' => WaitlistStatus::PROMOTED->value,
        ]);

        // Student 2 (PROMOTED) kini dapat mengunggah bukti transfer meski available_quota === 0!
        Sanctum::actingAs($student2);
        $this->post("/api/events/{$event->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('valid.png', 150, 'image/png'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', TicketStatus::PENDING_VERIFICATION->value);

        $this->assertSame(1, Ticket::query()->where('event_id', $event->id)->where('user_id', $student2->id)->count());
    }
}
