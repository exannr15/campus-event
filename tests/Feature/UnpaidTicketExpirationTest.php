<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Enums\WaitlistStatus;
use App\Models\Event;
use App\Models\EventWaitlist;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UnpaidTicketExpirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_unpaid_ticket_without_payment_proof_is_automatically_cancelled_and_restores_quota(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Teknik',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Seminar Berbayar Zombie Check',
            'price' => 50000,
            'payment_info' => 'BCA 1234567890 a.n. BEM FT',
            'total_quota' => 5,
            'available_quota' => 4,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // Tiket berbayar menggantung > 24 jam (1440 menit) tanpa bukti pembayaran
        $zombieTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $mahasiswa->id,
            'event_id' => $event->id,
            'status' => TicketStatus::PENDING_VERIFICATION,
            'payment_proof' => null,
        ]);
        $zombieTicket->forceFill(['created_at' => now()->subMinutes(1500)])->save();

        $this->artisan('tickets:expire-unpaid', ['--minutes' => 1440])
            ->expectsOutputToContain('1 tiket dibatalkan, 0 antrean waiting list dipromosikan')
            ->assertSuccessful();

        $this->assertSame(TicketStatus::CANCELLED, $zombieTicket->fresh()->status);
        $this->assertSame(5, $event->fresh()->available_quota);
    }

    public function test_paid_ticket_with_uploaded_payment_proof_is_not_cancelled(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Ekonomi',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Workshop Bisnis Kampus',
            'price' => 35000,
            'payment_info' => 'BNI 9876543210 a.n. BEM FE',
            'total_quota' => 10,
            'available_quota' => 9,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // Tiket berbayar sudah melewati 24 jam, TETAPI sudah mengunggah bukti transfer (menunggu verifikasi panitia)
        $uploadedTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $mahasiswa->id,
            'event_id' => $event->id,
            'status' => TicketStatus::PENDING_VERIFICATION,
            'payment_proof' => 'payment_proofs/bukti-valid.jpg',
        ]);
        $uploadedTicket->forceFill(['created_at' => now()->subHours(48)])->save();

        $this->artisan('tickets:expire-unpaid', ['--minutes' => 1440])
            ->expectsOutputToContain('0 tiket dibatalkan, 0 antrean waiting list dipromosikan')
            ->assertSuccessful();

        $this->assertSame(TicketStatus::PENDING_VERIFICATION, $uploadedTicket->fresh()->status);
        $this->assertSame(9, $event->fresh()->available_quota);
    }

    public function test_unpaid_ticket_within_time_limit_is_not_cancelled(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Kampus',
            'nim' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Konser Musik Kampus',
            'price' => 75000,
            'payment_info' => 'Mandiri 1122334455 a.n. BEM',
            'total_quota' => 10,
            'available_quota' => 9,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // Baru dibuat 30 menit lalu -> belum melewati batas 1440 menit
        $recentTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $mahasiswa->id,
            'event_id' => $event->id,
            'status' => TicketStatus::PENDING_VERIFICATION,
            'payment_proof' => null,
        ]);
        $recentTicket->forceFill(['created_at' => now()->subMinutes(30)])->save();

        $this->artisan('tickets:expire-unpaid', ['--minutes' => 1440])
            ->expectsOutputToContain('0 tiket dibatalkan, 0 antrean waiting list dipromosikan')
            ->assertSuccessful();

        $this->assertSame(TicketStatus::PENDING_VERIFICATION, $recentTicket->fresh()->status);
        $this->assertSame(9, $event->fresh()->available_quota);
    }

    public function test_expiring_unpaid_ticket_automatically_promotes_first_fifo_waitlist_participant(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas Ilmu Komputer',
            'nim' => null,
        ]);
        $zombieStudent = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $waitlistFirst = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $waitlistSecond = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'title' => 'Bootcamp AI Eksklusif',
            'price' => 100000,
            'payment_info' => 'BCA 5544332211 a.n. BEM Fasilkom',
            'total_quota' => 1,
            'available_quota' => 0,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // 1 tiket zombie mengambil satu-satunya kursi dan melewati batas 60 menit
        $zombieTicket = Ticket::query()->create([
            'ticket_code' => 'EVT-'.Str::uuid()->toString(),
            'user_id' => $zombieStudent->id,
            'event_id' => $event->id,
            'status' => TicketStatus::PENDING_VERIFICATION,
            'payment_proof' => null,
        ]);
        $zombieTicket->forceFill(['created_at' => now()->subMinutes(90)])->save();

        // 2 peserta menunggu di antrean Waiting List (FIFO)
        $firstEntry = EventWaitlist::query()->create([
            'event_id' => $event->id,
            'user_id' => $waitlistFirst->id,
            'status' => WaitlistStatus::WAITING,
        ]);
        $secondEntry = EventWaitlist::query()->create([
            'event_id' => $event->id,
            'user_id' => $waitlistSecond->id,
            'status' => WaitlistStatus::WAITING,
        ]);

        $this->artisan('tickets:expire-unpaid', ['--minutes' => 60])
            ->expectsOutputToContain('1 tiket dibatalkan, 1 antrean waiting list dipromosikan')
            ->assertSuccessful();

        // Tiket zombie dibatalkan, kuota tetap 0 (karena langsung dialihkan ke peserta FIFO pertama)
        $this->assertSame(TicketStatus::CANCELLED, $zombieTicket->fresh()->status);
        $this->assertSame(0, $event->fresh()->available_quota);

        // Peserta pertama dipromosikan (PROMOTED + promoted_at terisi), peserta kedua tetap WAITING
        $firstFresh = $firstEntry->fresh();
        $secondFresh = $secondEntry->fresh();

        $this->assertSame(WaitlistStatus::PROMOTED, $firstFresh->status);
        $this->assertNotNull($firstFresh->promoted_at);
        $this->assertSame(WaitlistStatus::WAITING, $secondFresh->status);
        $this->assertNull($secondFresh->promoted_at);
    }
}
