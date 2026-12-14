<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\WaitlistStatus;
use App\Exceptions\InvalidQuotaAdjustmentException;
use App\Exceptions\WaitlistConflictException;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
            ->with(['user', 'creator', 'organizers'])
            ->withCount([
                'waitlists as waitlist_count' => fn ($query) => $query->where('status', WaitlistStatus::WAITING),
            ])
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
     * Daftar event milik Panitia yang login + event kolaborasi (CO_ORGANIZER / GATE_SCANNER).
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
            ->with(['user', 'creator', 'organizers'])
            ->withCount([
                'waitlists as waitlist_count' => fn ($query) => $query->where('status', WaitlistStatus::WAITING),
            ])
            ->where(function ($query) use ($panitiaId): void {
                $query->where('user_id', $panitiaId)
                    ->orWhereHas('organizers', fn ($orgQuery) => $orgQuery->where('users.id', $panitiaId));
            })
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
            ->with(['user', 'creator', 'organizers'])
            ->withCount([
                'waitlists as waitlist_count' => fn ($query) => $query->where('status', WaitlistStatus::WAITING),
            ])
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

                $this->ensureOwner($event, $panitiaId, 'Anda tidak berhak mengubah event milik panitia lain.');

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
        $publicFilesToDelete = [];
        $privateProofsToDelete = [];

        DB::transaction(function () use ($eventId, $panitiaId, &$publicFilesToDelete, &$privateProofsToDelete): void {
            $event = Event::query()
                ->where('id', $eventId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureOwner($event, $panitiaId, 'Anda tidak berhak menghapus event milik panitia lain.');

            if ($event->banner_image !== null) {
                $publicFilesToDelete[] = $event->banner_image;
            }

            $proofPaths = $event->tickets()
                ->withTrashed()
                ->whereNotNull('payment_proof')
                ->pluck('payment_proof')
                ->all();

            foreach ($proofPaths as $path) {
                if (is_string($path) && $path !== '') {
                    $privateProofsToDelete[] = $path;
                }
            }

            $event->tickets()->withTrashed()->forceDelete();
            $event->delete();
        }, 3);

        if ($publicFilesToDelete !== []) {
            Storage::disk('public')->delete($publicFilesToDelete);
        }

        if ($privateProofsToDelete !== []) {
            Storage::disk('local')->delete($privateProofsToDelete);
            Storage::disk('public')->delete($privateProofsToDelete);
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function listEventOrganizers(int $eventId, User $panitia): Collection
    {
        $event = Event::query()->findOrFail($eventId);

        if (Gate::forUser($panitia)->denies('manageOrganizers', $event)) {
            throw new AuthorizationException('Hanya pembuat utama event yang dapat mengelola tim panitia.');
        }

        return $event->organizers()->orderBy('name')->get();
    }

    public function addEventOrganizer(int $eventId, User $owner, string $email, string $role): User
    {
        return DB::transaction(function () use ($eventId, $owner, $email, $role): User {
            $event = Event::query()->where('id', $eventId)->lockForUpdate()->firstOrFail();

            if (Gate::forUser($owner)->denies('manageOrganizers', $event)) {
                throw new AuthorizationException('Hanya pembuat utama event yang dapat mengundang petugas.');
            }

            $targetUser = User::query()->where('email', $email)->firstOrFail();

            if (! $targetUser->isPanitia()) {
                throw new WaitlistConflictException(
                    message: 'Hanya akun dengan peran Panitia yang dapat ditambahkan sebagai Co-Organizer atau Gate Scanner.',
                    errorCode: 'INVALID_ORGANIZER_ROLE',
                );
            }

            if ((int) $targetUser->id === (int) $event->user_id) {
                throw new WaitlistConflictException(
                    message: 'Pembuat utama event sudah memiliki akses penuh sebagai OWNER.',
                    errorCode: 'CANNOT_INVITE_OWNER',
                );
            }

            $event->organizers()->syncWithoutDetaching([
                $targetUser->id => ['role' => $role],
            ]);

            return $event->organizers()->where('users.id', $targetUser->id)->firstOrFail();
        });
    }

    public function removeEventOrganizer(int $eventId, User $owner, int $targetUserId): void
    {
        DB::transaction(function () use ($eventId, $owner, $targetUserId): void {
            $event = Event::query()->where('id', $eventId)->lockForUpdate()->firstOrFail();

            if (Gate::forUser($owner)->denies('manageOrganizers', $event)) {
                throw new AuthorizationException('Hanya pembuat utama event yang dapat menghapus akses petugas.');
            }

            $event->organizers()->detach($targetUserId);
        });
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function getEventTickets(int $eventId, User|int|null $panitia = null): Collection
    {
        $event = Event::query()->findOrFail($eventId);
        $panitiaUser = $this->resolveUser($panitia);

        if ($panitiaUser !== null && Gate::forUser($panitiaUser)->denies('viewParticipants', $event)) {
            throw new AuthorizationException('Anda tidak berhak melihat peserta event milik panitia lain.');
        }

        return $event->tickets()
            ->with('user')
            ->latest()
            ->get();
    }

    /**
     * @return array{event: Event, tickets: Collection<int, Ticket>}
     */
    public function getEventExportData(int $eventId, User|int|null $panitia = null): array
    {
        $event = Event::query()->findOrFail($eventId);
        $panitiaUser = $this->resolveUser($panitia);

        if ($panitiaUser !== null && Gate::forUser($panitiaUser)->denies('exportParticipants', $event)) {
            throw new AuthorizationException('Anda tidak berhak mengekspor laporan peserta event ini.');
        }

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

    private function ensureOwner(Event $event, ?int $panitiaId, string $message): void
    {
        if ($panitiaId !== null && (int) $event->user_id !== $panitiaId) {
            throw new AuthorizationException($message);
        }
    }

    private function resolveUser(User|int|null $panitia): ?User
    {
        if ($panitia instanceof User) {
            return $panitia;
        }

        return $panitia !== null ? User::query()->find($panitia) : null;
    }
}
