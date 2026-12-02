<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class DuplicateTicketClaimException extends DomainException
{
    public function __construct(string $message = 'Anda sudah mengklaim tiket untuk event ini.')
    {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: 'DUPLICATE_TICKET_CLAIM',
        );
    }
}
