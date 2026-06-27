<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Resources;

use Risnadar\DarbelinkPay\Auth\HmacSigner;
use Risnadar\DarbelinkPay\Http\SecureHttpClient;

class TransactionResource
{
    private const BASE = '/api/v1/transactions';

    public function __construct(
        private readonly SecureHttpClient $http,
        private readonly HmacSigner $signer,
        private readonly string $apiSecret,
        private readonly string $accessToken,
    ) {}

    public function list(array $filters = []): array
    {
        $hmac    = $this->signer->sign('GET', self::BASE, '', $this->apiSecret);
        $headers = array_merge(['Authorization' => "Bearer {$this->accessToken}"], $hmac);

        return $this->http->get(self::BASE, $headers, $filters);
    }

    public function find(string $referenceNo): array
    {
        $path    = self::BASE . '/' . rawurlencode($referenceNo);
        $hmac    = $this->signer->sign('GET', $path, '', $this->apiSecret);
        $headers = array_merge(['Authorization' => "Bearer {$this->accessToken}"], $hmac);

        return $this->http->get($path, $headers);
    }
}
