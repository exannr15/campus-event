<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

abstract class DomainException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extraErrors
     */
    public function __construct(
        string $message,
        protected readonly int $statusCode,
        protected readonly string $errorCode,
        protected readonly array $extraErrors = [],
    ) {
        parent::__construct($message, $statusCode);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getErrors(): array
    {
        return array_merge(
            ['code' => [$this->errorCode]],
            $this->extraErrors,
        );
    }
}
