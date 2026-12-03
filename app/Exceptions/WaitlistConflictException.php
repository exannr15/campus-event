<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class WaitlistConflictException extends DomainException
{
    public function __construct(string $message, string $errorCode = 'WAITLIST_CONFLICT')
    {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: $errorCode,
        );
    }
}
