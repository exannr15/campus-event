<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class MaxTicketAttemptsExceededException extends DomainException
{
    public function __construct(
        string $message = 'Batas maksimal pengajuan ulang (2x) untuk event ini telah tercapai.',
    ) {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: 'MAX_TICKET_ATTEMPTS_EXCEEDED',
        );
    }
}
