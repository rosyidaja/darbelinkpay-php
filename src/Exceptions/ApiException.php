<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Exceptions;

class ApiException extends DarbelinkPayException
{
    public function __construct(
        string $message,
        ?string $errorCode = null,
        private readonly int $httpStatus = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $errorCode, $httpStatus, $previous);
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }
}
