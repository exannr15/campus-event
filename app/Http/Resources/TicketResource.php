<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_code' => $this->ticket_code,
            'user_id' => $this->user_id,
            'event_id' => $this->event_id,
            'status' => $this->status instanceof TicketStatus ? $this->status->value : $this->status,
            'payment_proof' => $this->payment_proof,
            'payment_proof_url' => $this->payment_proof
                ? route('tickets.payment-proof', ['ticket' => $this->ticket_code])
                : null,
            'rejection_reason' => $this->rejection_reason,
            'event_rejected_attempts' => (int) ($this->getAttribute('event_rejected_attempts') ?? 0),
            'claimed_at' => $this->created_at?->toIso8601String(),
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'checked_in_by' => $this->checked_in_by,
            'event' => new EventResource($this->whenLoaded('event')),
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}
