<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Risnadar\DarbelinkPay\Auth\HmacSigner;
use Risnadar\DarbelinkPay\Auth\TokenCache;
use Risnadar\DarbelinkPay\Exceptions\AuthenticationException;
use Risnadar\DarbelinkPay\Http\SecureHttpClient;
use Risnadar\DarbelinkPay\Resources\AccountResource;
use Risnadar\DarbelinkPay\Resources\BalanceResource;
use Risnadar\DarbelinkPay\Resources\HoldResource;
use Risnadar\DarbelinkPay\Resources\TransactionResource;
use Risnadar\DarbelinkPay\Resources\TransferResource;

class DarbelinkPayClient
{
    private SecureHttpClient $http;
    private HmacSigner $signer;
    private TokenCache $tokenCache;

    private ?string $cachedToken = null;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $apiSecret,
        LoggerInterface $logger = new NullLogger(),
        ?string $cacheDir = null,
        bool $debug = false,
    ) {
        if (! $debug && ! str_starts_with($baseUrl, 'https://')) {
            throw new \InvalidArgumentException(
                "baseUrl must use HTTPS in production. Pass debug: true to allow HTTP in development."
            );
        }

        $this->http       = new SecureHttpClient($baseUrl, $logger);
        $this->signer     = new HmacSigner();
        $this->tokenCache = new TokenCache($apiKey, $apiSecret, $cacheDir);
    }

    public function balance(): BalanceResource
    {
        return new BalanceResource($this->http, $this->signer, $this->apiSecret, $this->token());
    }

    public function account(): AccountResource
    {
        return new AccountResource($this->http, $this->signer, $this->apiSecret, $this->token());
    }

    public function transfer(): TransferResource
    {
        return new TransferResource($this->http, $this->signer, $this->apiSecret, $this->token());
    }

    public function hold(): HoldResource
    {
        return new HoldResource($this->http, $this->signer, $this->apiSecret, $this->token());
    }

    public function transactions(): TransactionResource
    {
        return new TransactionResource($this->http, $this->signer, $this->apiSecret, $this->token());
    }

    private function token(): string
    {
        // Try in-memory first (fastest, same request lifecycle)
        if ($this->cachedToken !== null) {
            return $this->cachedToken;
        }

        // Try encrypted file cache
        $cached = $this->tokenCache->get();
        if ($cached !== null) {
            $this->cachedToken = $cached;
            return $cached;
        }

        return $this->fetchAndCacheToken();
    }

    private function fetchAndCacheToken(): string
    {
        $response = $this->http->post('/api/v1/auth/token', [], [
            'api_key'    => $this->apiKey,
            'api_secret' => $this->apiSecret,
        ]);

        if (empty($response['access_token'])) {
            throw new AuthenticationException(
                $response['message'] ?? 'Token acquisition failed.',
                $response['error_code'] ?? null,
                401,
            );
        }

        $token     = $response['access_token'];
        $expiresIn = (int) ($response['expires_in'] ?? 3600);

        $this->tokenCache->put($token, $expiresIn);
        $this->cachedToken = $token;

        return $token;
    }

    public function invalidateToken(): void
    {
        $this->cachedToken = null;
        $this->tokenCache->clear();
    }
}
