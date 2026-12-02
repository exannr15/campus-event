<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class InvalidQuotaAdjustmentException extends DomainException
{
    public function __construct(
        int $claimedCount,
        string $message = 'Total kuota baru tidak boleh lebih kecil dari jumlah tiket yang sudah diklaim.',
    ) {
        parent::__construct(
            message: $message,
            statusCode: Response::HTTP_UNPROCESSABLE_ENTITY,
            errorCode: 'INVALID_QUOTA_ADJUSTMENT',
            extraErrors: ['total_quota' => ["Minimal total kuota yang diperbolehkan adalah {$claimedCount}."]],
        );
    }
}
