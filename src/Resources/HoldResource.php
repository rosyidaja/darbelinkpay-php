<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Resources;

use Risnadar\DarbelinkPay\Auth\HmacSigner;
use Risnadar\DarbelinkPay\Exceptions\DarbelinkPayException;
use Risnadar\DarbelinkPay\Http\SecureHttpClient;

class HoldResource
{
    private const BASE = '/api/v1/hold';

    public function __construct(
        private readonly SecureHttpClient $http,
        private readonly HmacSigner $signer,
        private readonly string $apiSecret,
        private readonly string $accessToken,
    ) {}

    public function hold(string $partnerReferenceNo, int $amount, string $accountNumber): array
    {
        $body = [
            'partner_reference_no' => $partnerReferenceNo,
            'amount'               => $amount,
            'account_number'       => $accountNumber,
        ];

        $path    = self::BASE . '/amount';
        $headers = $this->buildHeaders('POST', $path, $body);

        return $this->http->post($path, $headers, $body);
    }

    public function release(string $partnerReferenceNo, string $holdReferenceNo = ''): array
    {
        if (empty($partnerReferenceNo)) {
            throw new DarbelinkPayException('Missing required parameter: partner_reference_no');
        }

        $body = array_filter([
            'partner_reference_no' => $partnerReferenceNo,
            'hold_reference_no'    => $holdReferenceNo,
        ]);

        $path    = self::BASE . '/release';
        $headers = $this->buildHeaders('POST', $path, $body);

        return $this->http->post($path, $headers, $body);
    }

    private function buildHeaders(string $method, string $path, array $body): array
    {
        $json = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $hmac = $this->signer->sign($method, $path, $json, $this->apiSecret);

        return array_merge(['Authorization' => "Bearer {$this->accessToken}"], $hmac);
    }
}
