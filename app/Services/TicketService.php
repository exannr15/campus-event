<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\TicketStatus;
use App\Exceptions\DuplicateTicketClaimException;
use App\Exceptions\EventNotClaimableException;
use App\Exceptions\QuotaExhaustedException;
use App\Exceptions\TicketAlreadyCheckedInException;
use App\Exceptions\TicketCannotBeCancelledException;
use App\Exceptions\TicketNotFoundException;
use App\Exceptions\TicketNotPendingVerificationException;
use App\Exceptions\TicketNotVerifiedException;
use App\Models\Event;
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

                $alreadyClaimed = Ticket::query()
                    ->where('user_id', $userId)
                    ->where('event_id', $eventId)
                    ->exists();

                if ($alreadyClaimed) {
                    throw new DuplicateTicketClaimException;
                }

                if ($event->available_quota <= 0) {
                    throw new QuotaExhaustedException;
                }

                $isPaidEvent = $event->price > 0;
                $status = $isPaidEvent
                    ? TicketStatus::PENDING_VERIFICATION
                    : TicketStatus::CLAIMED;

                if ($isPaidEvent && $paymentProof !== null) {
                    $extension = strtolower($paymentProof->getClientOriginalExtension() ?: 'jpg');
                    $filename = Str::uuid()->toString().'.'.$extension;
                    $storedProofPath = $paymentProof->storeAs('payment_proofs', $filename, 'public');
                }

                $event->decrement('available_quota');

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
                Storage::disk('public')->delete($storedProofPath);
            }

            throw new DuplicateTicketClaimException;
        } catch (Throwable $e) {
            if ($storedProofPath !== null) {
                Storage::disk('public')->delete($storedProofPath);
            }

            throw $e;
        }
    }

    /**
     * Verifikasi pembayaran manual oleh Panitia pemilik event (approve / reject).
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
                throw new AuthorizationException('Anda tidak berhak memverifikasi pembayaran tiket untuk event milik panitia lain.');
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

                if ($event->available_quota < $event->total_quota) {
                    $event->increment('available_quota');
                }
            }

            return $ticket->fresh(['event.user', 'user']);
        }, 3);
    }

    /**
     * Membatalkan tiket milik mahasiswa yang masih berstatus CLAIMED atau PENDING_VERIFICATION,
     * menghapus record tiket agar dapat klaim ulang, dan mengembalikan available_quota (+1).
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

            $ticket->delete();

            if ($event->available_quota < $event->total_quota) {
                $event->increment('available_quota');
            }

            if ($proofToDelete !== null) {
                Storage::disk('public')->delete($proofToDelete);
            }

            $event->refresh();

            $cancelledSummary['event'] = [
                'id' => $event->id,
                'title' => $event->title,
                'total_quota' => $event->total_quota,
                'available_quota' => $event->available_quota,
            ];

            return $cancelledSummary;
        }, 3);
    }

    public function checkInTicket(string $ticketCode, ?int $panitiaId = null): Ticket
    {
        return DB::transaction(function () use ($ticketCode, $panitiaId): Ticket {
            $ticket = Ticket::query()
                ->with(['event', 'user'])
                ->where('ticket_code', $ticketCode)
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                throw new TicketNotFoundException;
            }

            if ($panitiaId !== null && (int) $ticket->event?->user_id !== $panitiaId) {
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
                'checked_in_by' => $panitiaId,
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
     * @return Collection<int, Ticket>
     */
    public function getUserTickets(int $userId): Collection
    {
        return Ticket::query()
            ->with('event.user')
            ->where('user_id', $userId)
            ->latest()
            ->get();
    }

    /**
     * Daftar tiket berstatus PENDING_VERIFICATION khusus untuk event milik Panitia yang login.
     *
     * @return Collection<int, Ticket>
     */
    public function getPanitiaPendingPayments(int $panitiaId): Collection
    {
        return Ticket::query()
            ->with(['event', 'user'])
            ->where('status', TicketStatus::PENDING_VERIFICATION)
            ->whereHas('event', fn ($query) => $query->where('user_id', $panitiaId))
            ->oldest()
            ->get();
    }
}
