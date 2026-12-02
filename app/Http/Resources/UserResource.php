<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canViewSensitiveContact = $request->is('api/login', 'api/register')
            || ($viewer !== null && ((int) $viewer->id === (int) $this->id || $viewer->isPanitia()));

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when($canViewSensitiveContact, $this->email),
            'nim' => $this->nim,
            'role' => $this->role instanceof UserRole ? $this->role->value : $this->role,
            'organization_name' => $this->organization_name,
            'university' => $this->university,
            'phone' => $this->when($canViewSensitiveContact, $this->phone),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
