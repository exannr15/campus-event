<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class ConcurrencyStressTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:concurrency
        {--requests=20 : Jumlah request HTTP POST paralel yang ditembakkan bersamaan}
        {--quota=5 : Jumlah kuota awal event uji}
        {--url= : Base URL server Laravel (default dari APP_URL)}
        {--skip-checkin : Lewati uji concurrent double-scan QR check-in}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simulasi high-concurrency ticket claiming & double-scan QR check-in terhadap MySQL InnoDB';

    public function handle(): int
    {
        $totalRequests = max(1, (int) $this->option('requests'));
        $quota = max(1, (int) $this->option('quota'));
        $baseUrl = rtrim((string) ($this->option('url') ?: config('app.url', 'http://127.0.0.1:8000')), '/');

        $this->info('=== Campus Event & Ticket System — Concurrency Stress Test ===');
        $this->line("Target Server : {$baseUrl}");
        $this->line("Total Request : {$totalRequests} paralel");
        $this->line("Kuota Event   : {$quota}");
        $this->newLine();

        // 1. Pastikan akun Panitia tersedia
        $panitia = User::query()->firstOrCreate(
            ['email' => 'panitia@gmail.com'],
            [
                'name' => 'Panitia BEM Kampus',
                'nim' => null,
                'role' => UserRole::PANITIA,
                'password' => 'password123',
            ],
        );

        // 2. Siapkan N akun Mahasiswa & generate Sanctum token masing-masing
        $this->comment("Menyiapkan {$totalRequests} akun mahasiswa & token Sanctum...");
        $tokens = [];

        for ($i = 1; $i <= $totalRequests; $i++) {
            $student = User::query()->firstOrCreate(
                ['email' => "mahasiswa{$i}@gmail.com"],
                [
                    'name' => "Mahasiswa {$i}",
                    'nim' => sprintf('2026%04d', $i),
                    'role' => UserRole::MAHASISWA,
                    'password' => 'password123',
                ],
            );

            $tokens[$i] = $student->createToken('stress_test_token')->plainTextToken;
        }

        // 3. Siapkan 1 Event uji baru dengan total_quota = $quota dan available_quota = $quota
        $event = Event::query()->create([
            'title' => "Stress Test Konser Kampus ({$totalRequests} Req vs {$quota} Kuota)",
            'description' => 'Event otomatis untuk verifikasi Pessimistic Locking (lockForUpdate).',
            'event_date' => now()->addDays(10),
            'location' => 'Auditorium Utama Kampus',
            'total_quota' => $quota,
            'available_quota' => $quota,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
        ]);

        // 4. Tembakkan N request HTTP POST paralel secara bersamaan
        $this->comment("Menembakkan {$totalRequests} request POST paralel ke /api/events/{$event->id}/claim ...");
        $startedAt = microtime(true);

        $responses = Http::pool(function (Pool $pool) use ($tokens, $baseUrl, $event): void {
            foreach ($tokens as $index => $token) {
                $pool->as("req_{$index}")
                    ->acceptJson()
                    ->withToken($token)
                    ->timeout(30)
                    ->post("{$baseUrl}/api/events/{$event->id}/claim");
            }
        });

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        // 5. Hitung hasil respons
        $created201 = 0;
        $conflict409 = 0;
        $serverError500 = 0;
        $otherErrors = 0;
        $claimedTicketCodes = [];

        foreach ($responses as $res) {
            if ($res instanceof Throwable) {
                $otherErrors++;

                continue;
            }

            /** @var Response $res */
            $status = $res->status();
            if ($status === 201) {
                $created201++;
                $code = $res->json('data.ticket_code');
                if (is_string($code)) {
                    $claimedTicketCodes[] = $code;
                }
            } elseif ($status === 409) {
                $conflict409++;
            } elseif ($status >= 500) {
                $serverError500++;
            } else {
                $otherErrors++;
            }
        }

        $event->refresh();
        $ticketsInDb = Ticket::query()->where('event_id', $event->id)->count();
        $expectedConflicts = max(0, $totalRequests - $quota);

        $this->newLine();
        $this->table(
            ['Metrik Pengujian Klaim Tiket', 'Hasil', 'Ekspektasi'],
            [
                ['Total Request Dikirim', (string) $totalRequests, (string) $totalRequests],
                ['Sukses (HTTP 201 Created)', (string) $created201, (string) min($quota, $totalRequests)],
                ['Ditolak (HTTP 409 Conflict)', (string) $conflict409, (string) $expectedConflicts],
                ['Server Error (HTTP 500)', (string) $serverError500, '0'],
                ['Error Lain / Timeout', (string) $otherErrors, '0'],
                ['Sisa available_quota di MySQL', (string) $event->available_quota, '0'],
                ['Jumlah Baris Tiket di MySQL', (string) $ticketsInDb, (string) min($quota, $totalRequests)],
                ['Durasi Total', "{$durationMs} ms", '-'],
            ],
        );

        $claimPassed = $created201 === min($quota, $totalRequests)
            && $conflict409 === $expectedConflicts
            && $serverError500 === 0
            && $otherErrors === 0
            && $event->available_quota === 0
            && $ticketsInDb === min($quota, $totalRequests);

        // 6. Uji Concurrent Double-Scan QR Check-In
        $checkInPassed = true;
        if (! $this->option('skip-checkin') && $claimedTicketCodes !== []) {
            $sampleCode = $claimedTicketCodes[0];
            $panitiaToken = $panitia->createToken('stress_test_panitia')->plainTextToken;
            $scanAttempts = 5;

            $this->newLine();
            $this->comment("Menembakkan {$scanAttempts} request paralel Check-In QR untuk kode: {$sampleCode} ...");

            $scanResponses = Http::pool(function (Pool $pool) use ($scanAttempts, $baseUrl, $panitiaToken, $sampleCode): void {
                for ($i = 1; $i <= $scanAttempts; $i++) {
                    $pool->as("scan_{$i}")
                        ->acceptJson()
                        ->withToken($panitiaToken)
                        ->timeout(30)
                        ->post("{$baseUrl}/api/tickets/check-in", [
                            'ticket_code' => $sampleCode,
                        ]);
                }
            });

            $scanOk200 = 0;
            $scanConflict409 = 0;
            $scanOther = 0;

            foreach ($scanResponses as $res) {
                if ($res instanceof Throwable) {
                    $scanOther++;

                    continue;
                }

                if ($res->status() === 200) {
                    $scanOk200++;
                } elseif ($res->status() === 409) {
                    $scanConflict409++;
                } else {
                    $scanOther++;
                }
            }

            $this->table(
                ['Metrik Concurrent Check-In QR', 'Hasil', 'Ekspektasi'],
                [
                    ['Total Scan Paralel', (string) $scanAttempts, (string) $scanAttempts],
                    ['Check-In Valid (HTTP 200 OK)', (string) $scanOk200, '1'],
                    ['Scan Ulang Ditolak (HTTP 409 Conflict)', (string) $scanConflict409, (string) ($scanAttempts - 1)],
                    ['Error Lain', (string) $scanOther, '0'],
                ],
            );

            $checkInPassed = $scanOk200 === 1 && $scanConflict409 === ($scanAttempts - 1) && $scanOther === 0;
        }

        $this->newLine();
        if ($claimPassed && $checkInPassed) {
            $this->info('PASS: ZERO OVERSELLING & ZERO DOUBLE CHECK-IN TERVERIFIKASI!');

            return self::SUCCESS;
        }

        $this->error('FAIL: Ditemukan ketidaksesuaian pada hasil uji konkurensi.');

        return self::FAILURE;
    }
}
