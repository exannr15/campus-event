<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_attempts_return_401_with_remaining_attempts_and_6th_attempt_returns_429_with_retry_after(): void
    {
        $email = 'throttle.student@gmail.com';
        RateLimiter::clear(Str::transliterate(Str::lower($email).'|127.0.0.1'));

        User::factory()->create([
            'email' => $email,
            'password' => 'correctpassword123',
        ]);

        // Percobaan gagal 1–4 mengembalikan HTTP 401 beserta sisa percobaan (4, 3, 2, 1)
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $expectedRemaining = 5 - $attempt;

            $this->postJson('/api/login', [
                'email' => $email,
                'password' => 'wrong-pass-'.$attempt,
            ])->assertUnauthorized()
                ->assertJsonPath('status', 'error')
                ->assertJsonPath('remaining_attempts', $expectedRemaining)
                ->assertJsonFragment([
                    'message' => "Email atau kata sandi salah. Sisa percobaan: {$expectedRemaining} kali.",
                ]);
        }

        // Percobaan gagal ke-5 mengembalikan HTTP 401 dengan remaining_attempts = 0
        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'wrong-pass-5',
        ])->assertUnauthorized()
            ->assertJsonPath('remaining_attempts', 0);

        // Percobaan ke-6 langsung ditolak dengan HTTP 429 beserta retry_after > 0
        $lockedResponse = $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'correctpassword123',
        ]);

        $lockedResponse->assertTooManyRequests()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('remaining_attempts', 0)
            ->assertJsonPath('errors.code.0', 'TOO_MANY_REQUESTS');

        $retryAfter = (int) $lockedResponse->json('retry_after');
        $this->assertGreaterThan(0, $retryAfter);
        $this->assertLessThanOrEqual(60, $retryAfter);
        $this->assertStringContainsString("{$retryAfter} detik", (string) $lockedResponse->json('message'));
    }

    public function test_successful_login_after_two_failures_resets_attempt_counter(): void
    {
        $email = 'reset.student@gmail.com';
        RateLimiter::clear(Str::transliterate(Str::lower($email).'|127.0.0.1'));

        User::factory()->create([
            'email' => $email,
            'password' => 'correctpassword123',
        ]);

        // Gagal 2 kali -> sisa percobaan 3
        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'wrong-1',
        ])->assertUnauthorized()->assertJsonPath('remaining_attempts', 4);

        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'wrong-2',
        ])->assertUnauthorized()->assertJsonPath('remaining_attempts', 3);

        // Login berhasil -> counter di-reset otomatis
        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'correctpassword123',
        ])->assertOk()->assertJsonPath('status', 'success');

        // Jika gagal lagi setelah login sukses, sisa percobaan kembali ke 4 (bukan 2)
        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'wrong-again',
        ])->assertUnauthorized()->assertJsonPath('remaining_attempts', 4);
    }
}
