<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Risnadar\DarbelinkPay\Auth\HmacSigner;

class HmacSignerTest extends TestCase
{
    private HmacSigner $signer;

    protected function setUp(): void
    {
        $this->signer = new HmacSigner();
    }

    public function test_compute_matches_server_algorithm(): void
    {
        // This is the exact same algorithm as HmacSignatureVerifier.php on the server
        $timestamp  = '2026-06-27T10:00:00+00:00';
        $method     = 'POST';
        $path       = '/api/v1/balance';
        $body       = '{"account_number":"1234567890","bank_product":"snap"}';
        $secret     = 'test-secret-key';

        $bodyHash     = hash('sha256', $body);
        $stringToSign = "{$timestamp}:{$method}:{$path}:{$bodyHash}";
        $expected     = hash_hmac('sha256', $stringToSign, $secret);

        $actual = $this->signer->compute($timestamp, $method, $path, $body, $secret);

        $this->assertSame($expected, $actual);
    }

    public function test_sign_returns_timestamp_and_signature_headers(): void
    {
        $headers = $this->signer->sign('POST', '/api/v1/balance', '{}', 'secret');

        $this->assertArrayHasKey('X-Timestamp', $headers);
        $this->assertArrayHasKey('X-Signature', $headers);
        $this->assertNotEmpty($headers['X-Timestamp']);
        $this->assertNotEmpty($headers['X-Signature']);
    }

    public function test_sign_timestamp_is_iso8601(): void
    {
        $headers   = $this->signer->sign('POST', '/api/v1/balance', '{}', 'secret');
        $timestamp = $headers['X-Timestamp'];

        $parsed = \DateTime::createFromFormat(\DateTime::ATOM, $timestamp);

        $this->assertNotFalse($parsed, "X-Timestamp must be ISO 8601 / RFC 3339 format, got: {$timestamp}");
    }

    public function test_different_bodies_produce_different_signatures(): void
    {
        $ts  = '2026-06-27T10:00:00+00:00';
        $sig1 = $this->signer->compute($ts, 'POST', '/api/v1/balance', '{"account_number":"111"}', 'secret');
        $sig2 = $this->signer->compute($ts, 'POST', '/api/v1/balance', '{"account_number":"222"}', 'secret');

        $this->assertNotSame($sig1, $sig2);
    }

    public function test_empty_body_is_valid(): void
    {
        $headers = $this->signer->sign('GET', '/api/v1/transactions', '', 'secret');

        $this->assertNotEmpty($headers['X-Signature']);
    }
}
