<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    use ApiResponse;

    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 60;

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $isPanitia = $validated['role'] === UserRole::PANITIA->value;

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'organization_name' => $isPanitia ? $validated['organization_name'] : null,
            'nim' => $isPanitia ? null : $validated['nim'],
            'university' => $isPanitia ? null : $validated['university'],
            'phone' => $isPanitia ? null : $validated['phone'],
            'password' => $validated['password'],
        ]);

        Auth::forgetGuards();
        Auth::guard('web')->login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->successResponse(
            data: [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            message: 'Registrasi berhasil.',
            statusCode: Response::HTTP_CREATED,
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $throttleKey = $this->loginThrottleKey($validated['email'], (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'status' => 'error',
                'message' => "Terlalu banyak percobaan masuk yang gagal. Silakan coba lagi dalam {$seconds} detik.",
                'retry_after' => $seconds,
                'remaining_attempts' => 0,
                'errors' => [
                    'code' => ['TOO_MANY_REQUESTS'],
                    'retry_after' => [$seconds],
                ],
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        $user = User::query()->where('email', $validated['email'])->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);
            $remaining = max(0, RateLimiter::remaining($throttleKey, self::MAX_LOGIN_ATTEMPTS));

            $message = $remaining > 0
                ? "Email atau kata sandi salah. Sisa percobaan: {$remaining} kali."
                : 'Email atau kata sandi salah. Batas percobaan tercapai; akun dikunci sementara selama '.self::LOCKOUT_SECONDS.' detik.';

            return response()->json([
                'status' => 'error',
                'message' => $message,
                'remaining_attempts' => $remaining,
                'retry_after' => $remaining === 0 ? RateLimiter::availableIn($throttleKey) : null,
                'errors' => [
                    'credentials' => [$message],
                ],
            ], Response::HTTP_UNAUTHORIZED);
        }

        RateLimiter::clear($throttleKey);

        Auth::forgetGuards();
        Auth::guard('web')->login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->successResponse(
            data: [
                'user' => new UserResource($user),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            message: 'Login berhasil.',
        );
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(
            data: new UserResource($request->user()),
            message: 'Profil pengguna berhasil diambil.',
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $currentToken = $request->user()?->currentAccessToken();

        if ($currentToken instanceof PersonalAccessToken) {
            $currentToken->delete();
        } elseif ($request->bearerToken() !== null) {
            PersonalAccessToken::findToken($request->bearerToken())?->delete();
        }

        Auth::guard('web')->logout();
        Auth::forgetGuards();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $this->successResponse(
            data: null,
            message: 'Logout berhasil. Token telah dicabut.',
        );
    }

    private function loginThrottleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower($email).'|'.$ip);
    }
}
