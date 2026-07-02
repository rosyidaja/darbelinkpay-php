<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Resources;

use Risnadar\DarbelinkPay\Auth\HmacSigner;
use Risnadar\DarbelinkPay\Exceptions\DarbelinkPayException;
use Risnadar\DarbelinkPay\Http\SecureHttpClient;

class TransferResource
{
    private const BASE = '/api/v1/transfer';

    private const ALLOWED_TYPES = ['intrabank', 'interbank', 'bifast', 'rtgs', 'sknbi'];

    public function __construct(
        private readonly SecureHttpClient $http,
        private readonly HmacSigner $signer,
        private readonly string $apiSecret,
        private readonly string $accessToken,
    ) {}

    public function intrabank(array $params): array
    {
        return $this->transfer('intrabank', $params);
    }

    public function interbank(array $params): array
    {
        return $this->transfer('interbank', $params);
    }

    public function bifast(array $params): array
    {
        return $this->transfer('bifast', $params);
    }

    public function rtgs(array $params): array
    {
        return $this->transfer('rtgs', $params);
    }

    public function sknbi(array $params): array
    {
        return $this->transfer('sknbi', $params);
    }

    public function status(string $partnerReferenceNo, string $transactionDate = ''): array
    {
        $body = array_filter([
            'partner_reference_no' => $partnerReferenceNo,
            'transaction_date'     => $transactionDate,
        ]);

        $path    = self::BASE . '/status';
        $headers = $this->buildHeaders('POST', $path, $body);

        return $this->http->post($path, $headers, $body);
    }

    private function transfer(string $type, array $params): array
    {
        if (! in_array($type, self::ALLOWED_TYPES, true)) {
            throw new DarbelinkPayException("Unknown transfer type: {$type}");
        }

        $this->requireFields($params, ['partner_reference_no', 'amount', 'beneficiary_account_no']);

        $path    = self::BASE . '/' . $type;
        $headers = $this->buildHeaders('POST', $path, $params);

        return $this->http->post($path, $headers, $params);
    }

    private function requireFields(array $params, array $fields): void
    {
        foreach ($fields as $field) {
            if (empty($params[$field])) {
                throw new DarbelinkPayException("Missing required parameter: {$field}");
            }
        }
    }

    private function buildHeaders(string $method, string $path, array $body): array
    {
        $json = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $hmac = $this->signer->sign($method, $path, $json, $this->apiSecret);

        return array_merge(['Authorization' => "Bearer {$this->accessToken}"], $hmac);
    }
}
