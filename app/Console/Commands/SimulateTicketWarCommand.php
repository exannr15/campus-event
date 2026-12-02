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

class SimulateTicketWarCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:ticket-war
        {--quota=5 : Jumlah kuota awal event simulasi}
        {--users=100 : Jumlah mahasiswa yang berebut tiket secara bersamaan}
        {--url= : Base URL server Laravel (default dari config app.url)}
        {--keep-data : Pertahankan data simulasi di database setelah selesai}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simulasi Ticket War serentak (default 100 mahasiswa berebut 5 kuota) untuk demo UAS anti-overselling';

    public function handle(): int
    {
        $quota = max(1, (int) $this->option('quota'));
        $totalUsers = max(1, (int) $this->option('users'));
        $baseUrl = rtrim((string) ($this->option('url') ?: config('app.url', 'http://127.0.0.1:8000')), '/');

        $this->newLine();
        $this->info('==============================================================');
        $this->info('  DEMO UAS: SIMULASI TICKET WAR (HIGH-CONCURRENCY LOCK TEST)  ');
        $this->info('==============================================================');
        $this->line("  Target Server : {$baseUrl}/api/events/{id}/claim");
        $this->line("  Kuota Awal    : {$quota} tiket (Gratis)");
        $this->line("  Peserta War   : {$totalUsers} mahasiswa serentak");
        $this->newLine();

        // 1. Pastikan akun Panitia tersedia
        $panitia = User::query()->firstOrCreate(
            ['email' => 'panitia@gmail.com'],
            [
                'name' => 'Ketua Panitia BEM',
                'role' => UserRole::PANITIA,
                'organization_name' => 'BEM Universitas Nusantara',
                'nim' => null,
                'university' => null,
                'phone' => null,
                'password' => 'password123',
            ],
        );

        // 2. Buat 1 event simulasi gratis dengan total_quota = $quota & available_quota = $quota
        $event = Event::query()->create([
            'title' => "Simulasi Ticket War ({$totalUsers} Mahasiswa vs {$quota} Kuota)",
            'description' => 'Event simulasi otomatis untuk demonstrasi Pessimistic Locking (lockForUpdate) pada MySQL InnoDB.',
            'event_date' => now()->addDays(7)->setTime(19, 0),
            'location' => 'Auditorium Utama Kampus',
            'price' => 0,
            'payment_info' => null,
            'total_quota' => $quota,
            'available_quota' => $quota,
            'status' => EventStatus::PUBLISHED,
            'created_by' => $panitia->id,
            'user_id' => $panitia->id,
        ]);

        // 3. Siapkan N akun mahasiswa & generate token Sanctum aktif
        $this->comment("[1/3] Menyiapkan {$totalUsers} akun mahasiswa & token Sanctum...");
        $tokens = [];
        $createdSimUserIds = [];

        for ($i = 1; $i <= $totalUsers; $i++) {
            $email = "war.student.{$i}@demo.local";
            $student = User::query()->where('email', $email)->first();

            if ($student === null) {
                $student = User::query()->create([
                    'name' => "Mahasiswa War {$i}",
                    'email' => $email,
                    'role' => UserRole::MAHASISWA,
                    'nim' => sprintf('2029%05d', $i),
                    'university' => 'Universitas Nusantara',
                    'phone' => sprintf('0819000%05d', $i),
                    'organization_name' => null,
                    'password' => 'Password123',
                ]);
                $createdSimUserIds[] = $student->id;
            }

            $tokens[$i] = $student->createToken('ticket_war_demo')->plainTextToken;
        }

        // 4. Tembakkan N request HTTP POST serentak menggunakan Http::pool()
        $this->comment("[2/3] Menembakkan {$totalUsers} request POST serentak ke /api/events/{$event->id}/claim ...");
        $startedAt = microtime(true);

        $responses = Http::pool(function (Pool $pool) use ($tokens, $baseUrl, $event): void {
            foreach ($tokens as $index => $token) {
                $pool->as("student_{$index}")
                    ->acceptJson()
                    ->withToken($token)
                    ->timeout(30)
                    ->post("{$baseUrl}/api/events/{$event->id}/claim");
            }
        });

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        // 5. Rekapitulasi hasil respons HTTP
        $created201 = 0;
        $rejectedQuota = 0;
        $otherErrors = 0;

        foreach ($responses as $res) {
            if ($res instanceof Throwable) {
                $otherErrors++;

                continue;
            }

            /** @var Response $res */
            $status = $res->status();
            if ($status === 201) {
                $created201++;
            } elseif (in_array($status, [409, 422], true)) {
                $rejectedQuota++;
            } else {
                $otherErrors++;
            }
        }

        $event->refresh();
        $winningTickets = Ticket::query()
            ->with('user')
            ->where('event_id', $event->id)
            ->orderBy('id')
            ->get();

        $expectedWinners = min($quota, $totalUsers);
        $expectedRejected = max(0, $totalUsers - $quota);

        $this->newLine();
        $this->comment('[3/3] Ringkasan Hasil Simulasi Ticket War:');
        $this->table(
            ['Metrik Simulasi', 'Hasil Aktual', 'Ekspektasi'],
            [
                ['Kuota Awal', "{$quota} tiket", "{$quota} tiket"],
                ['Total Request Masuk Bersamaan', "{$totalUsers} request", "{$totalUsers} request"],
                ['Berhasil Dapat Tiket (HTTP 201 Created)', "{$created201} mahasiswa", "{$expectedWinners} mahasiswa"],
                ['Ditolak Karena Kuota Habis (HTTP 409 / 422)', "{$rejectedQuota} mahasiswa", "{$expectedRejected} mahasiswa"],
                ['Error Lain / Server Error (HTTP 500)', (string) $otherErrors, '0'],
                ['Sisa Kuota Akhir di Database (available_quota)', (string) $event->available_quota, '0 (Tidak Minus / Oversell)'],
                ['Total Baris Tiket di Database', (string) $winningTickets->count(), (string) $expectedWinners],
                ['Total Waktu Eksekusi', "{$durationMs} ms", '-'],
            ],
        );

        if ($winningTickets->isNotEmpty()) {
            $this->newLine();
            $this->info("Daftar {$winningTickets->count()} Pemenang E-Ticket:");
            $this->table(
                ['No', 'Nama Mahasiswa', 'NIM', 'Kode Tiket', 'Status'],
                $winningTickets->values()->map(fn (Ticket $ticket, int $idx): array => [
                    (string) ($idx + 1),
                    $ticket->user?->name ?? '-',
                    $ticket->user?->nim ?? '-',
                    $ticket->ticket_code,
                    $ticket->status->value,
                ])->all(),
            );
        }

        $passed = $created201 === $expectedWinners
            && $rejectedQuota === $expectedRejected
            && $otherErrors === 0
            && $event->available_quota === 0
            && $winningTickets->count() === $expectedWinners;

        // 6. Bersihkan data dummy simulasi agar database demo tetap bersih
        if (! $this->option('keep-data')) {
            Ticket::query()->where('event_id', $event->id)->delete();
            $event->delete();

            if ($createdSimUserIds !== []) {
                User::query()->whereIn('id', $createdSimUserIds)->each(function (User $u): void {
                    $u->tokens()->delete();
                    $u->delete();
                });
            }

            $this->line('Data dummy simulasi telah dibersihkan otomatis (gunakan --keep-data untuk menyimpannya).');
        }

        $this->newLine();
        if ($passed) {
            $this->info('PASS: TERBUKTI ZERO OVERSELLING! Sisa kuota tepat 0 dan tidak pernah minus.');

            return self::SUCCESS;
        }

        $this->error('FAIL: Hasil simulasi tidak sesuai ekspektasi. Pastikan server Laravel sedang berjalan.');

        return self::FAILURE;
    }
}
