<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EventOrganizerRole;
use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Enums\WaitlistStatus;
use App\Exceptions\DuplicateTicketClaimException;
use App\Exceptions\EventNotClaimableException;
use App\Exceptions\MaxTicketAttemptsExceededException;
use App\Exceptions\QuotaExhaustedException;
use App\Exceptions\TicketAlreadyCheckedInException;
use App\Exceptions\TicketCannotBeCancelledException;
use App\Exceptions\TicketNotFoundException;
use App\Exceptions\TicketNotPendingVerificationException;
use App\Exceptions\TicketNotVerifiedException;
use App\Exceptions\WaitlistConflictException;
use App\Models\Event;
use App\Models\EventWaitlist;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class TicketService
{
    public const MAX_ATTEMPTS = 2;

    public function claimTicket(int $userId, int $eventId, ?UploadedFile $paymentProof = null): Ticket
    {
        $storedProofPath = null;

        try {
            return DB::transaction(function () use ($userId, $eventId, $paymentProof, &$storedProofPath): Ticket {
                $event = Event::query()
                    ->where('id', $eventId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($event->status !== EventStatus::PUBLISHED) {
                    throw new EventNotClaimableException;
                }

                $hasActiveTicket = Ticket::query()
                    ->where('user_id', $userId)
                    ->where('event_id', $eventId)
                    ->whereIn('status', [
                        TicketStatus::PENDING_VERIFICATION,
                        TicketStatus::CLAIMED,
                        TicketStatus::CHECKED_IN,
                    ])
                    ->exists();

                if ($hasActiveTicket) {
                    throw new DuplicateTicketClaimException;
                }

                $this->ensureMaxRejectedAttemptsNotReached($userId, $eventId);

                // Cek apakah mahasiswa ini sudah dipromosikan dari Waiting List (slot prioritas untuk event berbayar)
                $promotedWaitlist = EventWaitlist::query()
                    ->where('event_id', $eventId)
                    ->where('user_id', $userId)
                    ->where('status', WaitlistStatus::PROMOTED)
                    ->lockForUpdate()
                    ->first();

                if ($promotedWaitlist === null && $event->available_quota <= 0) {
                    throw new QuotaExhaustedException;
                }

                $isPaidEvent = $event->price > 0;
                $status = $isPaidEvent
                    ? TicketStatus::PENDING_VERIFICATION
                    : TicketStatus::CLAIMED;

                if ($isPaidEvent && $paymentProof !== null) {
                    $extension = strtolower($paymentProof->getClientOriginalExtension() ?: 'jpg');
                    $filename = Str::uuid()->toString().'.'.$extension;
                    $storedProofPath = $paymentProof->storeAs('payment_proofs', $filename, 'local');
                }

                if ($promotedWaitlist === null) {
                    $event->decrement('available_quota');
                } else {
                    // Slot prioritas dari waitlist dikonsumsi
                    $promotedWaitlist->delete();
                }

                $ticket = Ticket::query()->create([
                    'ticket_code' => 'EVT-'.Str::uuid()->toString(),
                    'user_id' => $userId,
                    'event_id' => $eventId,
                    'status' => $status,
                    'payment_proof' => $storedProofPath,
                ]);

                return $ticket->load(['event.user', 'user']);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            if ($storedProofPath !== null) {
                Storage::disk('local')->delete($storedProofPath);
            }

            throw new DuplicateTicketClaimException;
        } catch (Throwable $e) {
            if ($storedProofPath !== null) {
                Storage::disk('local')->delete($storedProofPath);
            }

            throw $e;
        }
    }

    /**
     * Gabung antrean Waiting List (FIFO) ketika kuota event sudah penuh (available_quota === 0).
     *
     * @return array<string, mixed>
     */
    public function joinWaitlist(int $userId, int $eventId): array
    {
        return DB::transaction(function () use ($userId, $eventId): array {
            $event = Event::query()
                ->where('id', $eventId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($event->status !== EventStatus::PUBLISHED) {
                throw new EventNotClaimableException;
            }

            $hasActiveTicket = Ticket::query()
                ->where('event_id', $eventId)
                ->where('user_id', $userId)
                ->whereIn('status', [
                    TicketStatus::PENDING_VERIFICATION,
                    TicketStatus::CLAIMED,
                    TicketStatus::CHECKED_IN,
                ])
                ->exists();

            if ($hasActiveTicket) {
                throw new DuplicateTicketClaimException('Anda sudah memiliki tiket aktif untuk event ini.');
            }

            $this->ensureMaxRejectedAttemptsNotReached($userId, $eventId);

            if ($event->available_quota > 0) {
                throw new WaitlistConflictException(
                    message: 'Kuota event masih tersedia, silakan langsung klaim e-ticket.',
                    errorCode: 'QUOTA_STILL_AVAILABLE',
                );
            }

            $existing = EventWaitlist::query()
                ->where('event_id', $eventId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && in_array($existing->status, [WaitlistStatus::WAITING, WaitlistStatus::PROMOTED], true)) {
                throw new WaitlistConflictException(
                    message: 'Anda sudah terdaftar dalam antrean Waiting List untuk event ini.',
                    errorCode: 'ALREADY_IN_WAITLIST',
                );
            }

            if ($existing !== null) {
                $existing->delete();
            }

            $entry = EventWaitlist::query()->create([
                'event_id' => $eventId,
                'user_id' => $userId,
                'status' => WaitlistStatus::WAITING,
                'promoted_at' => null,
            ]);

            $position = EventWaitlist::query()
                ->where('event_id', $eventId)
                ->where('status', WaitlistStatus::WAITING)
                ->where('id', '<=', $entry->id)
                ->count();

            return [
                'id' => $entry->id,
                'event_id' => $eventId,
                'user_id' => $userId,
                'status' => $entry->status->value,
                'position' => $position,
                'promoted_at' => null,
                'created_at' => $entry->created_at?->toIso8601String(),
            ];
        }, 3);
    }

    /**
     * Keluar / membatalkan antrean Waiting List oleh mahasiswa.
     */
    public function leaveWaitlist(int $userId, int $eventId): void
    {
        DB::transaction(function () use ($userId, $eventId): void {
            $entry = EventWaitlist::query()
                ->where('event_id', $eventId)
                ->where('user_id', $userId)
                ->whereIn('status', [WaitlistStatus::WAITING, WaitlistStatus::PROMOTED])
                ->lockForUpdate()
                ->first();

            if ($entry === null) {
                throw new TicketNotFoundException('Data antrean Waiting List tidak ditemukan.');
            }

            $wasPromoted = $entry->status === WaitlistStatus::PROMOTED;
            $entry->delete();

            if ($wasPromoted) {
                $event = Event::query()->where('id', $eventId)->lockForUpdate()->firstOrFail();
                $this->promoteNextWaitlistOrRestoreQuota($event);
            }
        }, 3);
    }

    /**
     * Daftar antrean Waiting List aktif / dipromosikan milik mahasiswa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getUserWaitlists(int $userId): array
    {
        $entries = EventWaitlist::query()
            ->with('event.user')
            ->where('user_id', $userId)
            ->whereIn('status', [WaitlistStatus::WAITING, WaitlistStatus::PROMOTED])
            ->orderBy('id')
            ->get();

        return $entries->map(function (EventWaitlist $entry): array {
            $position = null;
            if ($entry->status === WaitlistStatus::WAITING) {
                $position = EventWaitlist::query()
                    ->where('event_id', $entry->event_id)
                    ->where('status', WaitlistStatus::WAITING)
                    ->where('id', '<=', $entry->id)
                    ->count();
            }

            return [
                'id' => $entry->id,
                'event_id' => $entry->event_id,
                'status' => $entry->status->value,
                'position' => $position,
                'promoted_at' => $entry->promoted_at?->toIso8601String(),
                'created_at' => $entry->created_at?->toIso8601String(),
                'event' => $entry->event !== null ? [
                    'id' => $entry->event->id,
                    'title' => $entry->event->title,
                    'event_date' => $entry->event->event_date?->toIso8601String(),
                    'location' => $entry->event->location,
                    'price' => $entry->event->price,
                    'payment_info' => $entry->event->payment_info,
                    'organizer_name' => $entry->event->user?->organization_name ?: $entry->event->user?->name,
                ] : null,
            ];
        })->all();
    }

    /**
     * Verifikasi pembayaran manual oleh Panitia (OWNER / CO_ORGANIZER).
     */
    public function verifyPayment(User $panitia, int $ticketId, string $action, ?string $rejectionReason = null): Ticket
    {
        return DB::transaction(function () use ($panitia, $ticketId, $action, $rejectionReason): Ticket {
            $ticket = Ticket::query()
                ->with(['event', 'user'])
                ->where('id', $ticketId)
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                throw new TicketNotFoundException;
            }

            if (Gate::forUser($panitia)->denies('verifyPayment', $ticket)) {
                throw new AuthorizationException('Anda tidak berhak memverifikasi pembayaran tiket untuk event ini.');
            }

            if ($ticket->status !== TicketStatus::PENDING_VERIFICATION) {
                throw new TicketNotPendingVerificationException;
            }

            if ($action === 'approve') {
                $ticket->update([
                    'status' => TicketStatus::CLAIMED,
                    'rejection_reason' => null,
                ]);
            } else {
                $event = Event::query()
                    ->where('id', $ticket->event_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $ticket->update([
                    'status' => TicketStatus::REJECTED,
                    'rejection_reason' => $rejectionReason ?: 'Bukti pembayaran tidak valid atau ditolak oleh panitia.',
                ]);

                $this->promoteNextWaitlistOrRestoreQuota($event);
            }

            return $ticket->fresh(['event.user', 'user']);
        }, 3);
    }

    /**
     * Membatalkan tiket milik mahasiswa yang masih berstatus CLAIMED atau PENDING_VERIFICATION,
     * lalu mempromosikan antrean Waiting List FIFO teratas (jika ada) atau mengembalikan available_quota (+1).
     *
     * @return array<string, mixed>
     */
    public function cancelTicket(int $userId, int $ticketId): array
    {
        return DB::transaction(function () use ($userId, $ticketId): array {
            $ticket = Ticket::query()
                ->where('id', $ticketId)
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                throw new TicketNotFoundException;
            }

            if ($ticket->user_id !== $userId) {
                throw new AuthorizationException('Anda tidak berhak membatalkan tiket milik pengguna lain.');
            }

            if (in_array($ticket->status, [TicketStatus::CHECKED_IN, TicketStatus::REJECTED], true)) {
                throw new TicketCannotBeCancelledException;
            }

            $event = Event::query()
                ->where('id', $ticket->event_id)
                ->lockForUpdate()
                ->firstOrFail();

            $proofToDelete = $ticket->payment_proof;

            $cancelledSummary = [
                'id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'event_id' => $ticket->event_id,
                'status' => TicketStatus::CANCELLED->value,
            ];

            $ticket->forceDelete();

            $promoted = $this->promoteNextWaitlistOrRestoreQuota($event);

            if ($proofToDelete !== null) {
                Storage::disk('local')->delete($proofToDelete);
                Storage::disk('public')->delete($proofToDelete);
            }

            $event->refresh();

            $cancelledSummary['promoted_waitlist_user_id'] = $promoted?->user_id;
            $cancelledSummary['event'] = [
                'id' => $event->id,
                'title' => $event->title,
                'total_quota' => $event->total_quota,
                'available_quota' => $event->available_quota,
            ];

            return $cancelledSummary;
        }, 3);
    }

    public function checkInTicket(string $ticketCode, User|int|null $panitia = null): Ticket
    {
        return DB::transaction(function () use ($ticketCode, $panitia): Ticket {
            $ticket = Ticket::query()
                ->with(['event', 'user'])
                ->where('ticket_code', $ticketCode)
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                throw new TicketNotFoundException;
            }

            $panitiaUser = $panitia instanceof User
                ? $panitia
                : ($panitia !== null ? User::query()->find($panitia) : null);

            if ($panitiaUser !== null && Gate::forUser($panitiaUser)->denies('checkIn', $ticket)) {
                throw new AuthorizationException('Anda tidak berhak memvalidasi tiket untuk event milik panitia lain.');
            }

            if (in_array($ticket->status, [TicketStatus::PENDING_VERIFICATION, TicketStatus::REJECTED, TicketStatus::CANCELLED], true)) {
                throw new TicketNotVerifiedException;
            }

            if ($ticket->status === TicketStatus::CHECKED_IN) {
                throw new TicketAlreadyCheckedInException(
                    checkedInAt: $ticket->checked_in_at?->toIso8601String(),
                );
            }

            $ticket->update([
                'status' => TicketStatus::CHECKED_IN,
                'checked_in_at' => now(),
                'checked_in_by' => $panitiaUser?->id,
            ]);

            return $ticket->fresh(['event', 'user']);
        }, 3);
    }

    public function getTicketForUser(User $user, int $ticketId): Ticket
    {
        $ticket = Ticket::query()
            ->with(['event.user', 'user'])
            ->find($ticketId);

        if ($ticket === null) {
            throw new TicketNotFoundException;
        }

        if (Gate::forUser($user)->denies('view', $ticket)) {
            throw new AuthorizationException('Anda tidak berhak mengakses detail tiket milik pengguna lain.');
        }

        return $ticket;
    }

    /**
     * Menghapus riwayat tiket milik mahasiswa yang berstatus REJECTED atau CANCELLED (soft delete
     * agar batas maksimal pengajuan ulang 2x tetap terjaga).
     */
    public function deleteTicketHistory(User $user, int $ticketId): void
    {
        $proofToDelete = null;

        DB::transaction(function () use ($user, $ticketId, &$proofToDelete): void {
            $ticket = Ticket::query()
                ->where('id', $ticketId)
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                throw new TicketNotFoundException;
            }

            if (Gate::forUser($user)->denies('delete', $ticket)) {
                throw new AuthorizationException('Hanya riwayat tiket Anda yang berstatus ditolak atau dibatalkan yang dapat dihapus.');
            }

            $proofToDelete = $ticket->payment_proof;

            if ($proofToDelete !== null) {
                $ticket->update(['payment_proof' => null]);
            }

            $ticket->delete();
        }, 3);

        if ($proofToDelete !== null) {
            Storage::disk('local')->delete($proofToDelete);
            Storage::disk('public')->delete($proofToDelete);
        }
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function getUserTickets(int $userId): Collection
    {
        $tickets = Ticket::query()
            ->with('event.user')
            ->where('user_id', $userId)
            ->latest()
            ->get();

        if ($tickets->isNotEmpty()) {
            $eventIds = $tickets->pluck('event_id')->unique()->values();
            $rejectedCounts = Ticket::withTrashed()
                ->selectRaw('event_id, COUNT(*) as total')
                ->where('user_id', $userId)
                ->whereIn('event_id', $eventIds)
                ->where('status', TicketStatus::REJECTED)
                ->groupBy('event_id')
                ->pluck('total', 'event_id');

            $tickets->each(function (Ticket $ticket) use ($rejectedCounts): void {
                $ticket->setAttribute('event_rejected_attempts', (int) ($rejectedCounts[$ticket->event_id] ?? 0));
            });
        }

        return $tickets;
    }

    /**
     * Daftar tiket PENDING_VERIFICATION untuk event milik Panitia (OWNER) atau CO_ORGANIZER.
     *
     * @return Collection<int, Ticket>
     */
    public function getPanitiaPendingPayments(int $panitiaId): Collection
    {
        return Ticket::query()
            ->with(['event', 'user'])
            ->where('status', TicketStatus::PENDING_VERIFICATION)
            ->whereHas('event', function ($query) use ($panitiaId): void {
                $query->where('user_id', $panitiaId)
                    ->orWhereHas('organizers', function ($orgQuery) use ($panitiaId): void {
                        $orgQuery->where('users.id', $panitiaId)
                            ->where('event_organizers.role', EventOrganizerRole::CO_ORGANIZER->value);
                    });
            })
            ->oldest()
            ->get();
    }

    /**
     * Membatalkan secara otomatis tiket berbayar yang masih berstatus PENDING_VERIFICATION
     * tanpa bukti pembayaran (zombie reservation) yang telah melewati batas waktu ($minutes),
     * lalu mempromosikan antrean Waiting List FIFO teratas atau mengembalikan available_quota (+1).
     *
     * @return array{expired_count: int, promoted_count: int}
     */
    public function expireUnpaidTickets(int $minutes = 1440): array
    {
        $cutoff = now()->subMinutes(max(1, $minutes));

        $candidateTicketIds = Ticket::query()
            ->where('status', TicketStatus::PENDING_VERIFICATION)
            ->where(function ($query): void {
                $query->whereNull('payment_proof')
                    ->orWhere('payment_proof', '');
            })
            ->where('created_at', '<=', $cutoff)
            ->whereHas('event', function ($query): void {
                $query->where('price', '>', 0);
            })
            ->orderBy('id')
            ->pluck('id');

        $expiredCount = 0;
        $promotedCount = 0;

        foreach ($candidateTicketIds as $ticketId) {
            DB::transaction(function () use ($ticketId, $cutoff, &$expiredCount, &$promotedCount): void {
                $ticket = Ticket::query()
                    ->where('id', $ticketId)
                    ->lockForUpdate()
                    ->first();

                if ($ticket === null
                    || $ticket->status !== TicketStatus::PENDING_VERIFICATION
                    || ($ticket->payment_proof !== null && $ticket->payment_proof !== '')
                    || $ticket->created_at === null
                    || $ticket->created_at->gt($cutoff)
                ) {
                    return;
                }

                $event = Event::query()
                    ->where('id', $ticket->event_id)
                    ->lockForUpdate()
                    ->first();

                if ($event === null || $event->price <= 0) {
                    return;
                }

                $ticket->update([
                    'status' => TicketStatus::CANCELLED,
                ]);

                $promoted = $this->promoteNextWaitlistOrRestoreQuota($event);

                $expiredCount++;

                if ($promoted !== null) {
                    $promotedCount++;
                }
            }, 3);
        }

        return [
            'expired_count' => $expiredCount,
            'promoted_count' => $promotedCount,
        ];
    }

    /**
     * Pastikan mahasiswa belum mencapai batas maksimal penolakan (MAX_ATTEMPTS = 2) pada event yang sama.
     */
    private function ensureMaxRejectedAttemptsNotReached(int $userId, int $eventId): void
    {
        $rejectedCount = Ticket::withTrashed()
            ->where('user_id', $userId)
            ->where('event_id', $eventId)
            ->where('status', TicketStatus::REJECTED)
            ->count();

        if ($rejectedCount >= self::MAX_ATTEMPTS) {
            throw new MaxTicketAttemptsExceededException;
        }
    }

    /**
     * Auto-Promote antrean Waiting List tertua (FIFO) di dalam transaksi terkunci,
     * atau kembalikan available_quota (+1) jika tidak ada antrean WAITING.
     */
    private function promoteNextWaitlistOrRestoreQuota(Event $event): ?EventWaitlist
    {
        $nextWaitlist = EventWaitlist::query()
            ->where('event_id', $event->id)
            ->where('status', WaitlistStatus::WAITING)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($nextWaitlist === null) {
            if ($event->available_quota < $event->total_quota) {
                $event->increment('available_quota');
            }

            return null;
        }

        if ($event->price === 0) {
            // Event Gratis: langsung terbitkan tiket CLAIMED untuk antrean FIFO teratas (kuota tetap 0)
            Ticket::query()->create([
                'ticket_code' => 'EVT-'.Str::uuid()->toString(),
                'user_id' => $nextWaitlist->user_id,
                'event_id' => $event->id,
                'status' => TicketStatus::CLAIMED,
            ]);
        }

        // Untuk event Gratis maupun Berbayar, ubah status waitlist menjadi PROMOTED
        $nextWaitlist->update([
            'status' => WaitlistStatus::PROMOTED,
            'promoted_at' => now(),
        ]);

        return $nextWaitlist;
    }
}
