<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $organizer = $this->relationLoaded('user') && $this->user !== null
            ? $this->user
            : ($this->relationLoaded('creator') ? $this->creator : null);

        $viewer = $request->user() ?? $request->user('sanctum');
        $myOrganizerRole = $viewer !== null && $viewer->isPanitia()
            ? $this->getOrganizerRoleFor($viewer)
            : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'event_date' => $this->event_date?->toIso8601String(),
            'location' => $this->location,
            'price' => $this->price,
            'payment_info' => $this->payment_info,
            'banner_image' => $this->banner_image,
            'banner_image_url' => $this->banner_image ? asset('storage/'.$this->banner_image) : null,
            'price_formatted' => $this->price === 0
                ? 'GRATIS'
                : 'Rp '.number_format($this->price, 0, ',', '.'),
            'is_free' => $this->price === 0,
            'total_quota' => $this->total_quota,
            'available_quota' => $this->available_quota,
            'claimed_count' => $this->total_quota - $this->available_quota,
            'waitlist_count' => (int) ($this->waitlist_count ?? 0),
            'status' => $this->status instanceof EventStatus ? $this->status->value : $this->status,
            'user_id' => $this->user_id,
            'created_by' => $this->created_by,
            'organizer_name' => $organizer?->organization_name ?: $organizer?->name,
            'my_organizer_role' => $myOrganizerRole,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
