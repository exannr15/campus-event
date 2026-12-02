<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    use ApiResponse;

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $this->errorResponse(
                message: 'Autentikasi diperlukan.',
                statusCode: Response::HTTP_UNAUTHORIZED,
                errors: ['code' => ['UNAUTHENTICATED']],
            );
        }

        $userRole = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;

        if (! in_array($userRole, $roles, true)) {
            return $this->errorResponse(
                message: 'Anda tidak memiliki hak akses untuk endpoint ini.',
                statusCode: Response::HTTP_FORBIDDEN,
                errors: ['code' => ['FORBIDDEN']],
            );
        }

        return $next($request);
    }
}
