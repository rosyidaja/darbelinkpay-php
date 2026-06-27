<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Exceptions;

class RateLimitException extends DarbelinkPayException
{
    public function __construct(
        private readonly int $retryAfter = 60,
        string $message = 'Rate limit exceeded.',
    ) {
        parent::__construct($message, 'RATE_LIMIT_EXCEEDED', 429);
    }

    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }
}
