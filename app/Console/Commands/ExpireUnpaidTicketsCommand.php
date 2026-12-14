<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\TicketService;
use Illuminate\Console\Command;

class ExpireUnpaidTicketsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:expire-unpaid {--minutes=1440 : Batas waktu pembayaran dalam menit sebelum tiket kedaluwarsa}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Membatalkan tiket berbayar tanpa bukti pembayaran yang melewati batas waktu dan mempromosikan antrean Waiting List FIFO';

    public function handle(TicketService $ticketService): int
    {
        $minutes = max(1, (int) $this->option('minutes'));

        $result = $ticketService->expireUnpaidTickets($minutes);

        $this->info(sprintf(
            'Selesai memproses tiket kedaluwarsa (> %d menit): %d tiket dibatalkan, %d antrean waiting list dipromosikan.',
            $minutes,
            $result['expired_count'],
            $result['promoted_count'],
        ));

        return self::SUCCESS;
    }
}
