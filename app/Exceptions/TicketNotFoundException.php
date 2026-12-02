<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class TicketNotFoundException extends DomainException
{
    public function __construct(string $message = 'Tiket dengan kode QR tersebut tidak ditemukan.')
    {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_NOT_FOUND,
            errorCode: 'TICKET_NOT_FOUND',
        );
    }
}
