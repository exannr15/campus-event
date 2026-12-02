<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ProfileService $profileService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return $this->successResponse(
            data: new UserResource($request->user()),
            message: 'Data profil berhasil diambil.',
        );
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $updated = $this->profileService->updateProfile(
            user: $request->user(),
            data: $request->validated(),
        );

        return $this->successResponse(
            data: new UserResource($updated),
            message: 'Profil berhasil diperbarui.',
        );
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->profileService->updatePassword(
            user: $request->user(),
            newPassword: (string) $request->validated('password'),
        );

        return $this->successResponse(
            data: null,
            message: 'Kata sandi berhasil diperbarui.',
        );
    }
}
