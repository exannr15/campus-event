<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'description',
    'event_date',
    'location',
    'total_quota',
    'available_quota',
    'price',
    'payment_info',
    'banner_image',
    'status',
    'created_by',
    'user_id',
])]
class Event extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Event $event): void {
            if ($event->user_id === null && $event->created_by !== null) {
                $event->user_id = $event->created_by;
            }

            if ($event->created_by === null && $event->user_id !== null) {
                $event->created_by = $event->user_id;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'total_quota' => 'integer',
            'available_quota' => 'integer',
            'price' => 'integer',
            'status' => EventStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function organizers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_organizers')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<EventWaitlist, $this>
     */
    public function waitlists(): HasMany
    {
        return $this->hasMany(EventWaitlist::class);
    }

    public function getOrganizerRoleFor(User $user): ?string
    {
        if ((int) $this->user_id === (int) $user->id) {
            return 'OWNER';
        }

        if ($this->relationLoaded('organizers')) {
            $member = $this->organizers->firstWhere('id', $user->id);

            return $member?->pivot?->role;
        }

        $member = $this->organizers()->where('users.id', $user->id)->first();

        return $member?->pivot?->role;
    }
}
