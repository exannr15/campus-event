<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class TicketAlreadyCheckedInException extends DomainException
{
    public function __construct(
        ?string $checkedInAt = null,
        string $message = 'Tiket sudah digunakan / sudah check-in sebelumnya.',
    ) {
        $extra = $checkedInAt !== null ? ['checked_in_at' => [$checkedInAt]] : [];

        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_CONFLICT,
            errorCode: 'TICKET_ALREADY_CHECKED_IN',
            extraErrors: $extra,
        );
    }
}
