<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Risnadar\DarbelinkPay\Exceptions\ApiException;
use Risnadar\DarbelinkPay\Exceptions\AuthenticationException;
use Risnadar\DarbelinkPay\Exceptions\InvalidSignatureException;
use Risnadar\DarbelinkPay\Exceptions\RateLimitException;

class SecureHttpClient
{
    private Client $guzzle;
    private LoggerInterface $logger;

    public function __construct(
        private readonly string $baseUrl,
        LoggerInterface $logger = new NullLogger(),
        int $timeoutSeconds = 30,
    ) {
        $this->logger = $logger;
        $stack = HandlerStack::create();
        $stack->push($this->loggingMiddleware());

        $this->guzzle = new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
            'timeout'  => $timeoutSeconds,
            'handler'  => $stack,
            'http_errors' => false,
        ]);
    }

    public function post(string $path, array $headers = [], array $body = []): array
    {
        return $this->request('POST', $path, $headers, $body);
    }

    public function get(string $path, array $headers = [], array $query = []): array
    {
        $options = ['headers' => $headers];
        if ($query) {
            $options['query'] = $query;
        }

        try {
            $response = $this->guzzle->get($path, $options);
        } catch (ConnectException $e) {
            throw new ApiException('Connection failed: ' . $e->getMessage(), 'CONNECTION_ERROR', 0, $e);
        }

        return $this->parseResponse($response);
    }

    private function request(string $method, string $path, array $headers, array $body): array
    {
        $json = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        try {
            $response = $this->guzzle->request($method, ltrim($path, '/'), [
                'headers' => array_merge(['Content-Type' => 'application/json', 'Accept' => 'application/json'], $headers),
                'body'    => $json,
            ]);
        } catch (ConnectException $e) {
            throw new ApiException('Connection failed: ' . $e->getMessage(), 'CONNECTION_ERROR', 0, $e);
        }

        return $this->parseResponse($response);
    }

    private function parseResponse(Response $response): array
    {
        $status = $response->getStatusCode();
        $body   = (string) $response->getBody();
        $data   = json_decode($body, true) ?? [];

        $message   = $data['message']    ?? $body;
        $errorCode = $data['error_code'] ?? null;

        match (true) {
            $status === 401                      => throw new AuthenticationException($message, $errorCode, 401),
            $status === 403 && str_contains(strtolower($message), 'signature')
                                                 => throw new InvalidSignatureException($message, $errorCode, 403),
            $status === 429                      => throw new RateLimitException((int) ($response->getHeaderLine('Retry-After') ?: 60)),
            $status >= 400                       => throw new ApiException($message, $errorCode, $status),
            default                              => null,
        };

        return $data;
    }

    private function loggingMiddleware(): callable
    {
        return Middleware::tap(
            before: function (Request $request) {
                $headers = $this->redactHeaders($request->getHeaders());
                $body    = $this->redactBody((string) $request->getBody());

                $this->logger->debug('DarbelinkPay → {method} {uri}', [
                    'method'  => $request->getMethod(),
                    'uri'     => (string) $request->getUri(),
                    'headers' => $headers,
                    'body'    => $body,
                ]);
            },
            after: function (Request $request, array $options, Response $response) {
                $this->logger->debug('DarbelinkPay ← {status}', [
                    'status' => $response->getStatusCode(),
                ]);
            },
        );
    }

    private function redactHeaders(array $headers): array
    {
        $sensitive = ['authorization'];
        foreach ($headers as $name => $values) {
            if (in_array(strtolower($name), $sensitive, true)) {
                $headers[$name] = ['[REDACTED]'];
            }
        }
        return $headers;
    }

    private function redactBody(string $body): string
    {
        if (empty($body)) {
            return $body;
        }

        $data = json_decode($body, true);
        if (! is_array($data)) {
            return $body;
        }

        foreach (['api_secret', 'password', 'secret'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = '[REDACTED]';
            }
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE) ?: $body;
    }
}
