<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $payload = [
                'name' => $data['name'],
            ];

            if ($user->isPanitia()) {
                $payload['organization_name'] = $data['organization_name'];
            } else {
                $payload['university'] = $data['university'];
                $payload['phone'] = $data['phone'];
            }

            $user->update($payload);

            return $user->fresh();
        });
    }

    public function updatePassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->update([
                'password' => $newPassword,
            ]);
        });
    }
}
