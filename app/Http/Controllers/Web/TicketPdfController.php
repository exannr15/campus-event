<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class TicketPdfController extends Controller
{
    public function download(Request $request, Ticket $ticket): Response
    {
        $ticket->loadMissing(['event.user', 'user']);

        $authenticatedUserId = auth()->id() ?? $request->user()?->id;

        if ((int) $ticket->user_id !== (int) $authenticatedUserId || Gate::forUser($request->user())->denies('view', $ticket)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin mengunduh tiket milik akun lain.');
        }

        $renderer = new ImageRenderer(
            new RendererStyle(180, 1),
            new SvgImageBackEnd,
        );
        $writer = new Writer($renderer);
        $qrSvg = $writer->writeString($ticket->ticket_code);
        $qrCodeDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);

        $pdf = Pdf::loadView('pdf.ticket', [
            'ticket' => $ticket,
            'event' => $ticket->event,
            'participant' => $ticket->user,
            'qrCodeDataUri' => $qrCodeDataUri,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Tiket-{$ticket->ticket_code}.pdf");
    }
}
