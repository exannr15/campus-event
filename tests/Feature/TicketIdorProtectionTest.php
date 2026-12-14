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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketIdorProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_mahasiswa_cannot_view_another_users_ticket_detail_or_certificate_data(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Teknik',
            'nim' => null,
        ]);
        $owner = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $attacker = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'total_quota' => 20,
            'available_quota' => 20,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        Sanctum::actingAs($owner);
        $claimed = $this->postJson("/api/events/{$event->id}/claim")->assertCreated();
        $ticketId = (int) $claimed->json('data.id');
        $ticketCode = (string) $claimed->json('data.ticket_code');

        // Panitia melakukan check-in sehingga tiket memiliki data E-Sertifikat & PDF
        Sanctum::actingAs($panitia);
        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])->assertOk();

        $ticket = Ticket::query()->with('event')->findOrFail($ticketId);

        // Policy check: pemilik sah diizinkan, mahasiswa lain ditolak
        $this->assertTrue(Gate::forUser($owner)->allows('view', $ticket));
        $this->assertFalse(Gate::forUser($attacker)->allows('view', $ticket));

        // Pemilik sah dapat mengakses detail tiket / data e-sertifikat miliknya
        Sanctum::actingAs($owner);
        $this->getJson("/api/tickets/{$ticketId}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticketId)
            ->assertJsonPath('data.status', TicketStatus::CHECKED_IN->value);

        // Mahasiswa lain (IDOR) wajib diblokir 403 Forbidden
        Sanctum::actingAs($attacker);
        $this->getJson("/api/tickets/{$ticketId}")
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');

        // Daftar /api/my-tickets mahasiswa lain tidak boleh membocorkan tiket milik owner
        $myTickets = $this->getJson('/api/my-tickets')->assertOk();
        $myTickets->assertJsonCount(0, 'data');
        $this->assertStringNotContainsString($ticketCode, (string) $myTickets->getContent());
    }

    public function test_mahasiswa_cannot_cancel_or_delete_history_of_another_users_ticket(): void
    {
        Storage::fake('public');

        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Ekonomi',
            'nim' => null,
        ]);
        $owner = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $attacker = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $freeEvent = Event::factory()->create([
            'price' => 0,
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        $paidEvent = Event::factory()->create([
            'price' => 25000,
            'payment_info' => 'BCA 1234567890 a.n. BEM',
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // Owner klaim tiket gratis (CLAIMED) dan tiket berbayar (lalu ditolak panitia -> REJECTED)
        Sanctum::actingAs($owner);
        $claimedTicketId = (int) $this->postJson("/api/events/{$freeEvent->id}/claim")
            ->assertCreated()
            ->json('data.id');

        $paidTicketId = (int) $this->post("/api/events/{$paidEvent->id}/claim", [
            'payment_proof' => UploadedFile::fake()->create('bukti.jpg', 200, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->json('data.id');

        Sanctum::actingAs($panitia);
        $this->postJson("/api/tickets/{$paidTicketId}/verify-payment", [
            'action' => 'reject',
            'rejection_reason' => 'Bukti tidak terbaca',
        ])->assertOk();

        $claimedTicket = Ticket::query()->findOrFail($claimedTicketId);
        $rejectedTicket = Ticket::query()->findOrFail($paidTicketId);

        // Policy check
        $this->assertTrue(Gate::forUser($owner)->allows('cancel', $claimedTicket));
        $this->assertFalse(Gate::forUser($attacker)->allows('cancel', $claimedTicket));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $rejectedTicket));
        $this->assertFalse(Gate::forUser($attacker)->allows('delete', $rejectedTicket));

        // Attacker mencoba cancel & delete riwayat tiket milik owner -> wajib 403 Forbidden
        Sanctum::actingAs($attacker);

        $this->postJson("/api/tickets/{$claimedTicketId}/cancel")
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');

        $this->deleteJson("/api/tickets/{$paidTicketId}")
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');

        // Pastikan data tiket & kuota tetap utuh tidak termodifikasi
        $this->assertSame(9, $freeEvent->fresh()->available_quota);
        $this->assertDatabaseHas('tickets', ['id' => $claimedTicketId, 'status' => TicketStatus::CLAIMED->value]);
        $this->assertDatabaseHas('tickets', ['id' => $paidTicketId, 'deleted_at' => null]);
    }

    public function test_throttle_15_per_minute_blocks_ticket_claim_and_qr_check_in_spam(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Pusat',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'total_quota' => 5,
            'available_quota' => 5,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // 1. Spam klaim tiket oleh 1 mahasiswa: 15 request pertama diproses, request ke-16 wajib 429
        Sanctum::actingAs($mahasiswa);
        for ($i = 1; $i <= 15; $i++) {
            $res = $this->postJson("/api/events/{$event->id}/claim");
            $this->assertNotEquals(429, $res->status(), "Request klaim ke-{$i} seharusnya belum kena throttle.");
        }

        $this->postJson("/api/events/{$event->id}/claim")
            ->assertTooManyRequests()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'TOO_MANY_REQUESTS');

        // 2. Brute-force kode tiket pada check-in QR oleh 1 panitia: 15 request pertama diproses, ke-16 wajib 429
        Sanctum::actingAs($panitia);
        for ($i = 1; $i <= 15; $i++) {
            $res = $this->postJson('/api/tickets/check-in', [
                'ticket_code' => "EVT-FAKE-CODE-{$i}",
            ]);
            $this->assertNotEquals(429, $res->status(), "Request check-in ke-{$i} seharusnya belum kena throttle.");
        }

        $this->postJson('/api/tickets/check-in', [
            'ticket_code' => 'EVT-FAKE-CODE-16',
        ])->assertTooManyRequests()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'TOO_MANY_REQUESTS');
    }

    public function test_ticket_pdf_download_returns_200_for_owner_and_403_for_other_mahasiswa(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Ilmu Komputer',
            'nim' => null,
        ]);
        $owner = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $attacker = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Konferensi Keamanan Siber',
            'total_quota' => 15,
            'available_quota' => 15,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        Sanctum::actingAs($owner);
        $claimed = $this->postJson("/api/events/{$event->id}/claim")->assertCreated();
        $ticketId = (int) $claimed->json('data.id');
        $ticketCode = (string) $claimed->json('data.ticket_code');

        // Pemilik tiket bisa mengunduh PDF asli -> 200 OK & header PDF valid
        $ownerResponse = $this->get(route('mahasiswa.tickets.pdf', ['ticket' => $ticketId]));
        $ownerResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $ownerResponse->headers->get('Content-Type'));
        $this->assertStringContainsString("Tiket-{$ticketCode}.pdf", (string) $ownerResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $ownerResponse->getContent());

        // Mahasiswa lain (IDOR) mencoba membuka URL PDF -> wajib 403 Forbidden dengan pesan & halaman 403 khusus
        Sanctum::actingAs($attacker);
        $this->get(route('mahasiswa.tickets.pdf', ['ticket' => $ticketId]))
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Akses ditolak. Anda tidak memiliki izin mengunduh tiket milik akun lain.')
            ->assertSee('Kembali ke Dashboard');
    }

    public function test_api_login_establishes_web_session_for_direct_browser_pdf_idor_protection_and_logout_clears_it(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Kampus',
            'nim' => null,
        ]);
        $owner = User::factory()->create([
            'role' => UserRole::MAHASISWA,
            'email' => 'owner.session@gmail.com',
            'password' => 'password123',
        ]);
        $attacker = User::factory()->create([
            'role' => UserRole::MAHASISWA,
            'email' => 'attacker.session@gmail.com',
            'password' => 'password123',
        ]);

        $event = Event::factory()->create([
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // Owner login via /api/login (mengaktifkan token Sanctum + Laravel Web Session)
        $ownerLogin = $this->postJson('/api/login', [
            'email' => $owner->email,
            'password' => 'password123',
        ])->assertOk();

        $ownerToken = (string) $ownerLogin->json('data.token');
        $ticketId = (int) $this->withToken($ownerToken)
            ->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.id');

        // Akses langsung URL PDF tanpa Authorization header (mengandalkan web session) -> 200 OK
        $this->get(route('mahasiswa.tickets.pdf', ['ticket' => $ticketId]))
            ->assertOk();

        // Logout membersihkan token & web session
        $this->withToken($ownerToken)
            ->postJson('/api/logout')
            ->assertOk();

        $this->flushHeaders();
        $this->assertGuest('web');

        // Attacker login via /api/login lalu membuka URL PDF milik owner langsung di browser -> 403 Forbidden (bukan redirect ke /login)
        $this->postJson('/api/login', [
            'email' => $attacker->email,
            'password' => 'password123',
        ])->assertOk();

        $this->get(route('mahasiswa.tickets.pdf', ['ticket' => $ticketId]))
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Akses ditolak. Anda tidak memiliki izin mengunduh tiket milik akun lain.');
    }
}
