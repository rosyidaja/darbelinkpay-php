<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Auth;

use Risnadar\DarbelinkPay\Exceptions\DarbelinkPayException;

class TokenCache
{
    private const CIPHER    = 'aes-256-gcm';
    private const TAG_LEN   = 16;
    private const REFRESH_BUFFER = 60; // seconds before expiry to refresh

    private string $cacheFile;
    private string $encKey;

    public function __construct(string $apiKey, string $apiSecret, ?string $cacheDir = null)
    {
        $dir = rtrim($cacheDir ?? sys_get_temp_dir(), DIRECTORY_SEPARATOR);
        $this->cacheFile = $dir . DIRECTORY_SEPARATOR . 'dpay_' . hash('sha256', $apiKey) . '.cache';
        // Derive encryption key from api_secret — never store the secret itself
        $this->encKey = substr(hash('sha256', $apiSecret, true), 0, 32);
    }

    public function get(): ?string
    {
        if (! file_exists($this->cacheFile)) {
            return null;
        }

        $payload = @file_get_contents($this->cacheFile);
        if ($payload === false) {
            return null;
        }

        $data = $this->decrypt($payload);
        if ($data === null) {
            return null;
        }

        $decoded = json_decode($data, true);
        if (! is_array($decoded) || empty($decoded['token']) || empty($decoded['expires_at'])) {
            return null;
        }

        if (time() >= ($decoded['expires_at'] - self::REFRESH_BUFFER)) {
            return null;
        }

        return $decoded['token'];
    }

    public function put(string $token, int $expiresIn): void
    {
        $payload = json_encode([
            'token'      => $token,
            'expires_at' => time() + $expiresIn,
        ], JSON_THROW_ON_ERROR);

        $encrypted = $this->encrypt($payload);

        if (@file_put_contents($this->cacheFile, $encrypted, LOCK_EX) === false) {
            // Non-fatal: caching is best-effort
        }
    }

    public function clear(): void
    {
        if (file_exists($this->cacheFile)) {
            @unlink($this->cacheFile);
        }
    }

    private function encrypt(string $plaintext): string
    {
        $iv = random_bytes(openssl_cipher_iv_length(self::CIPHER));
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $this->encKey, OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LEN);

        if ($ciphertext === false) {
            throw new DarbelinkPayException('Token cache encryption failed.');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    private function decrypt(string $encoded): ?string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false) {
            return null;
        }

        $ivLen = openssl_cipher_iv_length(self::CIPHER);
        if (strlen($raw) <= $ivLen + self::TAG_LEN) {
            return null;
        }

        $iv         = substr($raw, 0, $ivLen);
        $tag        = substr($raw, $ivLen, self::TAG_LEN);
        $ciphertext = substr($raw, $ivLen + self::TAG_LEN);

        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $this->encKey, OPENSSL_RAW_DATA, $iv, $tag);

        return $plaintext === false ? null : $plaintext;
    }
}
