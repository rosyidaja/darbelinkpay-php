<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Resources;

use Risnadar\DarbelinkPay\Auth\HmacSigner;
use Risnadar\DarbelinkPay\Http\SecureHttpClient;

class AccountResource
{
    private const PATH = '/api/v1/account/inquiry';

    public function __construct(
        private readonly SecureHttpClient $http,
        private readonly HmacSigner $signer,
        private readonly string $apiSecret,
        private readonly string $accessToken,
    ) {}

    public function inquiry(
        string $accountNo,
        string $type = 'internal',
        string $bankCode = '',
        string $partnerReferenceNo = '',
    ): array {
        $body = array_filter([
            'account_no'           => $accountNo,
            'type'                 => $type,
            'bank_code'            => $bankCode ?: null,
            'partner_reference_no' => $partnerReferenceNo ?: null,
        ]);

        $headers = $this->buildHeaders('POST', self::PATH, $body);

        return $this->http->post(self::PATH, $headers, $body);
    }

    private function buildHeaders(string $method, string $path, array $body): array
    {
        $json = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $hmac = $this->signer->sign($method, $path, $json, $this->apiSecret);

        return array_merge(['Authorization' => "Bearer {$this->accessToken}"], $hmac);
    }
}
