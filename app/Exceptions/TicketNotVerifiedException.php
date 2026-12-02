<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class TicketNotVerifiedException extends DomainException
{
    public function __construct(
        string $message = 'Pembayaran tiket belum diverifikasi atau telah ditolak oleh panitia.',
    ) {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: 'TICKET_PAYMENT_NOT_VERIFIED',
        );
    }
}
