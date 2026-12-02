<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\TicketResource;
use App\Services\EventService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly EventService $eventService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $events = $this->eventService->listEvents(
            search: $request->string('search')->toString() ?: null,
            status: $request->string('status')->toString() ?: null,
            ticketType: $request->string('ticket_type')->toString() ?: null,
            availability: ($request->string('quota_status')->toString() ?: $request->string('availability')->toString()) ?: null,
            perPage: max(1, min(100, (int) $request->integer('per_page', 15))),
        );

        return $this->successResponse(
            data: [
                'items' => EventResource::collection($events->items()),
                'pagination' => [
                    'current_page' => $events->currentPage(),
                    'last_page' => $events->lastPage(),
                    'per_page' => $events->perPage(),
                    'total' => $events->total(),
                ],
            ],
            message: 'Daftar event berhasil diambil.',
        );
    }

    public function panitiaIndex(Request $request): JsonResponse
    {
        $events = $this->eventService->listPanitiaEvents(
            panitiaId: (int) $request->user()->id,
            search: $request->string('search')->toString() ?: null,
            status: $request->string('status')->toString() ?: null,
            perPage: max(1, min(100, (int) $request->integer('per_page', 50))),
        );

        return $this->successResponse(
            data: [
                'items' => EventResource::collection($events->items()),
                'pagination' => [
                    'current_page' => $events->currentPage(),
                    'last_page' => $events->lastPage(),
                    'per_page' => $events->perPage(),
                    'total' => $events->total(),
                ],
            ],
            message: 'Daftar event panitia berhasil diambil.',
        );
    }

    public function show(int $event): JsonResponse
    {
        $eventModel = $this->eventService->getEventById($event);

        return $this->successResponse(
            data: new EventResource($eventModel),
            message: 'Detail event berhasil diambil.',
        );
    }

    public function store(StoreEventRequest $request): JsonResponse
    {
        $event = $this->eventService->createEvent(
            creatorId: (int) $request->user()->id,
            data: $request->validated(),
            bannerImage: $request->file('banner_image'),
        );

        return $this->successResponse(
            data: new EventResource($event),
            message: 'Event baru berhasil dibuat.',
            statusCode: Response::HTTP_CREATED,
        );
    }

    public function update(UpdateEventRequest $request, int $event): JsonResponse
    {
        $updated = $this->eventService->updateEvent(
            eventId: $event,
            data: $request->validated(),
            panitiaId: (int) $request->user()->id,
            bannerImage: $request->file('banner_image'),
        );

        return $this->successResponse(
            data: new EventResource($updated),
            message: 'Event berhasil diperbarui.',
        );
    }

    public function destroy(Request $request, int $event): JsonResponse
    {
        $this->eventService->deleteEvent(
            eventId: $event,
            panitiaId: (int) $request->user()->id,
        );

        return $this->successResponse(
            data: null,
            message: 'Event berhasil dihapus atau dibatalkan.',
        );
    }

    public function tickets(Request $request, int $event): JsonResponse
    {
        $tickets = $this->eventService->getEventTickets(
            eventId: $event,
            panitiaId: (int) $request->user()->id,
        );

        return $this->successResponse(
            data: TicketResource::collection($tickets),
            message: 'Daftar tiket peserta berhasil diambil.',
        );
    }

    public function exportCsv(Request $request, int $event): StreamedResponse
    {
        $export = $this->eventService->getEventExportData(
            eventId: $event,
            panitiaId: (int) $request->user()->id,
        );
        $eventModel = $export['event'];
        $tickets = $export['tickets'];

        $slug = Str::slug($eventModel->title) ?: 'event';
        $filename = "peserta-event-{$eventModel->id}-{$slug}.csv";

        return response()->streamDownload(function () use ($tickets): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Microsoft Excel membaca karakter dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'Nama Mahasiswa',
                'Asal Universitas',
                'NIM',
                'Email',
                'Nomor HP',
                'Kode Tiket',
                'Status Kehadiran',
                'Waktu Check-In',
            ]);

            foreach ($tickets as $index => $ticket) {
                $statusLabel = $ticket->status === TicketStatus::CHECKED_IN
                    ? 'Sudah Check-In'
                    : 'Belum Check-In';

                fputcsv($handle, [
                    $index + 1,
                    $ticket->user?->name ?? '-',
                    $ticket->user?->university ?? '-',
                    $ticket->user?->nim ?? '-',
                    $ticket->user?->email ?? '-',
                    $ticket->user?->phone ?? '-',
                    $ticket->ticket_code,
                    $statusLabel,
                    $ticket->checked_in_at?->format('Y-m-d H:i:s') ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
