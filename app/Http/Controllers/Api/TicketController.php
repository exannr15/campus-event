<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\CheckInTicketRequest;
use App\Http\Requests\Ticket\ClaimTicketRequest;
use App\Http\Requests\Ticket\VerifyPaymentRequest;
use App\Http\Resources\TicketResource;
use App\Services\TicketService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TicketController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TicketService $ticketService,
    ) {}

    public function claim(ClaimTicketRequest $request, int $event): JsonResponse
    {
        $ticket = $this->ticketService->claimTicket(
            userId: (int) $request->user()->id,
            eventId: $event,
            paymentProof: $request->file('payment_proof'),
        );

        $message = $ticket->status->value === 'PENDING_VERIFICATION'
            ? 'Bukti pembayaran berhasil dikirim. Menunggu konfirmasi Panitia.'
            : 'E-ticket berhasil diklaim.';

        return $this->successResponse(
            data: new TicketResource($ticket),
            message: $message,
            statusCode: Response::HTTP_CREATED,
        );
    }

    public function verifyPayment(VerifyPaymentRequest $request, int $ticket): JsonResponse
    {
        $verified = $this->ticketService->verifyPayment(
            panitia: $request->user(),
            ticketId: $ticket,
            action: (string) $request->validated('action'),
            rejectionReason: $request->validated('rejection_reason'),
        );

        $message = $request->validated('action') === 'approve'
            ? 'Pembayaran disetujui. E-ticket mahasiswa kini aktif.'
            : 'Pembayaran ditolak dan kuota event telah dikembalikan.';

        return $this->successResponse(
            data: new TicketResource($verified),
            message: $message,
        );
    }

    public function pendingPayments(Request $request): JsonResponse
    {
        $tickets = $this->ticketService->getPanitiaPendingPayments((int) $request->user()->id);

        return $this->successResponse(
            data: TicketResource::collection($tickets),
            message: 'Daftar pembayaran menunggu verifikasi berhasil diambil.',
        );
    }

    public function cancel(Request $request, int $ticket): JsonResponse
    {
        $cancelled = $this->ticketService->cancelTicket(
            userId: (int) $request->user()->id,
            ticketId: $ticket,
        );

        return $this->successResponse(
            data: $cancelled,
            message: 'Tiket berhasil dibatalkan dan kuota event telah dikembalikan.',
        );
    }

    public function destroy(Request $request, int $ticket): JsonResponse
    {
        $this->ticketService->deleteTicketHistory(
            user: $request->user(),
            ticketId: $ticket,
        );

        return $this->successResponse(
            data: null,
            message: 'Riwayat tiket berhasil dihapus.',
        );
    }

    public function show(Request $request, int $ticket): JsonResponse
    {
        $ticketModel = $this->ticketService->getTicketForUser(
            user: $request->user(),
            ticketId: $ticket,
        );

        return $this->successResponse(
            data: new TicketResource($ticketModel),
            message: 'Detail e-ticket berhasil diambil.',
        );
    }

    public function myTickets(Request $request): JsonResponse
    {
        $tickets = $this->ticketService->getUserTickets((int) $request->user()->id);

        return $this->successResponse(
            data: TicketResource::collection($tickets),
            message: 'Daftar e-ticket Anda berhasil diambil.',
        );
    }

    public function joinWaitlist(Request $request, int $event): JsonResponse
    {
        $entry = $this->ticketService->joinWaitlist(
            userId: (int) $request->user()->id,
            eventId: $event,
        );

        return $this->successResponse(
            data: $entry,
            message: "Berhasil masuk antrean Waiting List (Posisi #{$entry['position']}).",
            statusCode: Response::HTTP_CREATED,
        );
    }

    public function leaveWaitlist(Request $request, int $event): JsonResponse
    {
        $this->ticketService->leaveWaitlist(
            userId: (int) $request->user()->id,
            eventId: $event,
        );

        return $this->successResponse(
            data: null,
            message: 'Anda telah keluar dari antrean Waiting List.',
        );
    }

    public function myWaitlists(Request $request): JsonResponse
    {
        $entries = $this->ticketService->getUserWaitlists((int) $request->user()->id);

        return $this->successResponse(
            data: $entries,
            message: 'Daftar antrean Waiting List Anda berhasil diambil.',
        );
    }

    public function checkIn(CheckInTicketRequest $request): JsonResponse
    {
        $ticket = $this->ticketService->checkInTicket(
            ticketCode: $request->validated('ticket_code'),
            panitia: $request->user(),
        );

        return $this->successResponse(
            data: new TicketResource($ticket),
            message: 'Check-in tiket berhasil divalidasi.',
        );
    }
}
