<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class TicketNotPendingVerificationException extends DomainException
{
    public function __construct(
        string $message = 'Tiket ini tidak sedang dalam status menunggu verifikasi pembayaran.',
    ) {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: 'TICKET_NOT_PENDING_VERIFICATION',
        );
    }
}
