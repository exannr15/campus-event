<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_panitia_a_is_blocked_with_403_from_modifying_deleting_exporting_or_checking_in_panitia_b_event(): void
    {
        $panitiaA = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas A',
            'nim' => null,
            'university' => null,
            'phone' => null,
        ]);
        $panitiaB = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Fakultas B',
            'nim' => null,
            'university' => null,
            'phone' => null,
        ]);
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $eventB = Event::factory()->create([
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitiaB->id,
            'user_id' => $panitiaB->id,
        ]);

        Sanctum::actingAs($mahasiswa);
        $ticketCode = $this->postJson("/api/events/{$eventB->id}/claim")
            ->assertCreated()
            ->json('data.ticket_code');

        // Panitia A mencoba akses lintas akun (IDOR) ke event Panitia B -> semua wajib 403
        Sanctum::actingAs($panitiaA);

        $this->putJson("/api/events/{$eventB->id}", ['title' => 'Hacked Title'])
            ->assertForbidden();

        $this->deleteJson("/api/events/{$eventB->id}")
            ->assertForbidden();

        $this->getJson("/api/events/{$eventB->id}/tickets")
            ->assertForbidden();

        $this->get("/api/events/{$eventB->id}/export-csv", ['Accept' => 'application/json'])
            ->assertForbidden();

        $this->postJson('/api/tickets/check-in', ['ticket_code' => $ticketCode])
            ->assertForbidden();
    }

    public function test_mahasiswa_a_is_blocked_with_403_from_viewing_or_cancelling_mahasiswa_b_ticket(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Kampus',
            'nim' => null,
        ]);
        $mahasiswaA = User::factory()->create(['role' => UserRole::MAHASISWA]);
        $mahasiswaB = User::factory()->create(['role' => UserRole::MAHASISWA]);

        $event = Event::factory()->create([
            'total_quota' => 10,
            'available_quota' => 10,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        Sanctum::actingAs($mahasiswaB);
        $ticketBId = $this->postJson("/api/events/{$event->id}/claim")
            ->assertCreated()
            ->json('data.id');

        // Mahasiswa B (pemilik sah) bisa melihat detail tiketnya sendiri
        $this->getJson("/api/tickets/{$ticketBId}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticketBId);

        // Mahasiswa A mencoba melihat atau membatalkan tiket Mahasiswa B -> wajib 403
        Sanctum::actingAs($mahasiswaA);

        $this->getJson("/api/tickets/{$ticketBId}")
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');

        $this->postJson("/api/tickets/{$ticketBId}/cancel")
            ->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'FORBIDDEN');
    }

    public function test_mass_assignment_and_xss_and_public_pii_protection(): void
    {
        $panitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'email' => 'secret.panitia@gmail.com',
            'organization_name' => 'BEM Pusat',
            'nim' => null,
        ]);
        $victimPanitia = User::factory()->create([
            'role' => UserRole::PANITIA,
            'organization_name' => 'BEM Korban',
            'nim' => null,
        ]);

        // 1. Suntikan user_id palsu, available_quota palsu, dan tag <script> XSS
        Sanctum::actingAs($panitia);
        $created = $this->postJson('/api/events', [
            'title' => '<script>alert("xss")</script>Seminar Keamanan',
            'description' => '<img src=x onerror=alert(1)>Deskripsi Aman',
            'event_date' => now()->addDays(5)->toDateTimeString(),
            'location' => '<b>Auditorium</b> Utama',
            'total_quota' => 10,
            'available_quota' => 9999,
            'user_id' => $victimPanitia->id,
            'created_by' => $victimPanitia->id,
        ])->assertCreated();

        // Owner tetap panitia yang login, available_quota tetap 10, dan tag HTML dibersihkan
        $created->assertJsonPath('data.user_id', $panitia->id)
            ->assertJsonPath('data.created_by', $panitia->id)
            ->assertJsonPath('data.available_quota', 10)
            ->assertJsonPath('data.location', 'Auditorium Utama');

        $this->assertStringNotContainsString('<script>', (string) $created->json('data.title'));
        $this->assertStringNotContainsString('<img', (string) $created->json('data.description'));

        // 2. Endpoint publik /api/events tidak boleh membocorkan email, phone, atau password
        $publicList = $this->getJson('/api/events')->assertOk();
        $rawBody = $publicList->getContent();
        $this->assertStringNotContainsString('secret.panitia@gmail.com', (string) $rawBody);
        $this->assertStringNotContainsString('password', (string) $rawBody);

        // 3. Mahasiswa tidak bisa menyuntikkan role: "panitia" untuk membuat event
        $mahasiswa = User::factory()->create(['role' => UserRole::MAHASISWA]);
        Sanctum::actingAs($mahasiswa);
        $this->postJson('/api/events', [
            'title' => 'Attempt Escalation',
            'event_date' => now()->addDays(5)->toDateTimeString(),
            'location' => 'Kampus',
            'total_quota' => 5,
            'role' => 'panitia',
        ])->assertForbidden();
    }

    public function test_login_rate_limiting_blocks_brute_force_after_five_attempts_with_429(): void
    {
        $email = 'bruteforce.target@gmail.com';
        RateLimiter::clear(strtolower($email).'|127.0.0.1');

        User::factory()->create([
            'email' => $email,
            'password' => 'correctpassword123',
        ]);

        // 5 percobaan pertama ditolak dengan 401 Unauthorized
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => $email,
                'password' => 'wrong-password-'.$attempt,
            ])->assertUnauthorized();
        }

        // Percobaan ke-6 dalam 1 menit wajib diblokir dengan 429 Too Many Requests
        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'wrong-password-6',
        ])->assertTooManyRequests()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('errors.code.0', 'TOO_MANY_REQUESTS');
    }

    public function test_security_headers_are_present_on_web_and_api_responses(): void
    {
        $webResponse = $this->get('/')->assertOk();
        $webResponse->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotNull($webResponse->headers->get('Permissions-Policy'));

        $apiResponse = $this->getJson('/api/events')->assertOk();
        $apiResponse->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotNull($apiResponse->headers->get('Permissions-Policy'));
    }
}
