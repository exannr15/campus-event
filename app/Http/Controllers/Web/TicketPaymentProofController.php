<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class TicketPaymentProofController extends Controller
{
    public function show(Request $request, Ticket $ticket): Response
    {
        $ticket->loadMissing(['event', 'user']);

        if (Gate::forUser($request->user())->denies('view', $ticket)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk melihat bukti pembayaran tiket ini.');
        }

        if ($ticket->payment_proof === null || $ticket->payment_proof === '') {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        if (Storage::disk('local')->exists($ticket->payment_proof)) {
            return Storage::disk('local')->response($ticket->payment_proof, null, [
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        if (Storage::disk('public')->exists($ticket->payment_proof)) {
            return Storage::disk('public')->response($ticket->payment_proof, null, [
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        abort(404, 'File bukti pembayaran tidak ditemukan.');
    }
}
