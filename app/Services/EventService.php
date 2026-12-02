<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EventStatus;
use App\Exceptions\InvalidQuotaAdjustmentException;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class EventService
{
    /**
     * Daftar event publik untuk Katalog & Dashboard Mahasiswa (semua panitia/fakultas).
     *
     * @return LengthAwarePaginator<int, Event>
     */
    public function listEvents(
        ?string $search = null,
        ?string $status = null,
        ?string $ticketType = null,
        ?string $availability = null,
        int $perPage = 15,
    ): LengthAwarePaginator {
        return Event::query()
            ->with(['user', 'creator'])
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
            ->when($ticketType === 'free', fn ($query) => $query->where('price', 0))
            ->when($ticketType === 'paid', fn ($query) => $query->where('price', '>', 0))
            ->when($availability === 'available', fn ($query) => $query->where('available_quota', '>', 0))
            ->orderBy('event_date')
            ->paginate($perPage);
    }

    /**
     * Daftar event khusus milik Panitia yang sedang login (Data Isolation / Multi-Tenancy).
     *
     * @return LengthAwarePaginator<int, Event>
     */
    public function listPanitiaEvents(
        int $panitiaId,
        ?string $search = null,
        ?string $status = null,
        int $perPage = 50,
    ): LengthAwarePaginator {
        return Event::query()
            ->with(['user', 'creator'])
            ->where('user_id', $panitiaId)
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('event_date')
            ->paginate($perPage);
    }

    public function getEventById(int $eventId): Event
    {
        return Event::query()
            ->with(['user', 'creator'])
            ->findOrFail($eventId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEvent(int $creatorId, array $data, ?UploadedFile $bannerImage = null): Event
    {
        $storedBannerPath = null;

        try {
            return DB::transaction(function () use ($creatorId, $data, $bannerImage, &$storedBannerPath): Event {
                $totalQuota = (int) $data['total_quota'];
                $price = (int) ($data['price'] ?? 0);

                if ($bannerImage !== null) {
                    $storedBannerPath = $this->storeBanner($bannerImage);
                }

                $event = Event::query()->create([
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'event_date' => $data['event_date'],
                    'location' => $data['location'],
                    'price' => $price,
                    'payment_info' => $price > 0 ? ($data['payment_info'] ?? null) : null,
                    'banner_image' => $storedBannerPath,
                    'total_quota' => $totalQuota,
                    'available_quota' => $totalQuota,
                    'status' => $data['status'] ?? EventStatus::PUBLISHED->value,
                    'created_by' => $creatorId,
                    'user_id' => $creatorId,
                ]);

                return $event->load(['user', 'creator']);
            });
        } catch (Throwable $e) {
            if ($storedBannerPath !== null) {
                Storage::disk('public')->delete($storedBannerPath);
            }

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEvent(int $eventId, array $data, ?int $panitiaId = null, ?UploadedFile $bannerImage = null): Event
    {
        $newBannerPath = null;
        $oldBannerPath = null;

        try {
            $updated = DB::transaction(function () use ($eventId, $data, $panitiaId, $bannerImage, &$newBannerPath, &$oldBannerPath): Event {
                $event = Event::query()
                    ->where('id', $eventId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensurePanitiaOwnsEvent($event, $panitiaId, 'Anda tidak berhak mengubah event milik panitia lain.');

                $payload = array_intersect_key($data, array_flip([
                    'title',
                    'description',
                    'event_date',
                    'location',
                    'price',
                    'payment_info',
                    'status',
                ]));

                if (array_key_exists('total_quota', $data)) {
                    $newTotalQuota = (int) $data['total_quota'];
                    $claimedCount = $event->total_quota - $event->available_quota;

                    if ($newTotalQuota < $claimedCount) {
                        throw new InvalidQuotaAdjustmentException($claimedCount);
                    }

                    $payload['total_quota'] = $newTotalQuota;
                    $payload['available_quota'] = $newTotalQuota - $claimedCount;
                }

                if ($bannerImage !== null) {
                    $oldBannerPath = $event->banner_image;
                    $newBannerPath = $this->storeBanner($bannerImage);
                    $payload['banner_image'] = $newBannerPath;
                }

                $event->update($payload);

                return $event->fresh(['user', 'creator']);
            }, 3);

            if ($oldBannerPath !== null && $oldBannerPath !== $newBannerPath) {
                Storage::disk('public')->delete($oldBannerPath);
            }

            return $updated;
        } catch (Throwable $e) {
            if ($newBannerPath !== null) {
                Storage::disk('public')->delete($newBannerPath);
            }

            throw $e;
        }
    }

    public function deleteEvent(int $eventId, int $panitiaId): void
    {
        $bannerToDelete = null;

        DB::transaction(function () use ($eventId, $panitiaId, &$bannerToDelete): void {
            $event = Event::query()
                ->where('id', $eventId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensurePanitiaOwnsEvent($event, $panitiaId, 'Anda tidak berhak menghapus event milik panitia lain.');

            if ($event->tickets()->exists()) {
                $event->update(['status' => EventStatus::CANCELLED]);

                return;
            }

            $bannerToDelete = $event->banner_image;
            $event->delete();
        }, 3);

        if ($bannerToDelete !== null) {
            Storage::disk('public')->delete($bannerToDelete);
        }
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function getEventTickets(int $eventId, ?int $panitiaId = null): Collection
    {
        $event = Event::query()->findOrFail($eventId);
        $this->ensurePanitiaOwnsEvent($event, $panitiaId, 'Anda tidak berhak melihat peserta event milik panitia lain.');

        return $event->tickets()
            ->with('user')
            ->latest()
            ->get();
    }

    /**
     * @return array{event: Event, tickets: Collection<int, Ticket>}
     */
    public function getEventExportData(int $eventId, ?int $panitiaId = null): array
    {
        $event = Event::query()->findOrFail($eventId);
        $this->ensurePanitiaOwnsEvent($event, $panitiaId, 'Anda tidak berhak mengekspor laporan peserta event milik panitia lain.');

        $tickets = $event->tickets()
            ->with('user')
            ->orderBy('created_at')
            ->get();

        return [
            'event' => $event,
            'tickets' => $tickets,
        ];
    }

    private function storeBanner(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $file->storeAs('event_banners', $filename, 'public');
    }

    private function ensurePanitiaOwnsEvent(Event $event, ?int $panitiaId, string $message): void
    {
        if ($panitiaId !== null && (int) $event->user_id !== $panitiaId) {
            throw new AuthorizationException($message);
        }
    }
}
