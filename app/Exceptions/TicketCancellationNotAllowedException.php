<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class TicketCancellationNotAllowedException extends DomainException
{
    public function __construct(
        string $message = 'Tiket yang sudah check-in tidak dapat dibatalkan.',
    ) {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: 'TICKET_CANNOT_BE_CANCELLED',
        );
    }
}
