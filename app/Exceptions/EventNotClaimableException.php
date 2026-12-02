<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class EventNotClaimableException extends DomainException
{
    public function __construct(string $message = 'Event ini tidak sedang dibuka untuk klaim tiket.')
    {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: 'EVENT_NOT_CLAIMABLE',
        );
    }
}
