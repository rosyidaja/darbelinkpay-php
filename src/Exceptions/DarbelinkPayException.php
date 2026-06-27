<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Exceptions;

use RuntimeException;

class DarbelinkPayException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly ?string $errorCode = null,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }
}
