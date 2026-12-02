<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class QuotaExhaustedException extends DomainException
{
    public function __construct(string $message = 'Kuota tiket untuk event ini sudah habis.')
    {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: 'QUOTA_EXHAUSTED',
        );
    }
}
