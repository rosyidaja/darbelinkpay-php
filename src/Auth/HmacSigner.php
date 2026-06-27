<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Auth;

class HmacSigner
{
    public function sign(string $method, string $path, string $body, string $secret): array
    {
        $timestamp = (new \DateTime('now', new \DateTimeZone('UTC')))->format(\DateTime::ATOM);
        $signature = $this->compute($timestamp, strtoupper($method), $path, $body, $secret);

        return [
            'X-Timestamp' => $timestamp,
            'X-Signature' => $signature,
        ];
    }

    public function compute(string $timestamp, string $method, string $path, string $body, string $secret): string
    {
        $bodyHash     = hash('sha256', $body);
        $stringToSign = "{$timestamp}:{$method}:{$path}:{$bodyHash}";
        return hash_hmac('sha256', $stringToSign, $secret);
    }
}
