<?php

declare(strict_types=1);

namespace Risnadar\DarbelinkPay\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Risnadar\DarbelinkPay\Auth\TokenCache;

class TokenCacheTest extends TestCase
{
    private string $cacheDir;
    private TokenCache $cache;

    protected function setUp(): void
    {
        $this->cacheDir = sys_get_temp_dir() . '/dpay_test_' . uniqid();
        mkdir($this->cacheDir, 0700, true);
        $this->cache = new TokenCache('test-api-key', 'test-api-secret', $this->cacheDir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->cacheDir . '/*'));
        rmdir($this->cacheDir);
    }

    public function test_returns_null_when_no_cache_exists(): void
    {
        $this->assertNull($this->cache->get());
    }

    public function test_stores_and_retrieves_token(): void
    {
        $this->cache->put('my-jwt-token', 3600);

        $this->assertSame('my-jwt-token', $this->cache->get());
    }

    public function test_returns_null_when_token_expired(): void
    {
        $this->cache->put('expired-token', 0); // expires_in = 0 → already expired

        $this->assertNull($this->cache->get());
    }

    public function test_returns_null_60_seconds_before_expiry(): void
    {
        $this->cache->put('near-expiry-token', 59); // less than REFRESH_BUFFER of 60s

        $this->assertNull($this->cache->get());
    }

    public function test_clear_removes_cached_token(): void
    {
        $this->cache->put('my-jwt-token', 3600);
        $this->cache->clear();

        $this->assertNull($this->cache->get());
    }

    public function test_cache_is_encrypted_on_disk(): void
    {
        $this->cache->put('sensitive-token', 3600);

        $files = glob($this->cacheDir . '/dpay_*.cache');
        $this->assertNotEmpty($files);

        $raw = file_get_contents($files[0]);

        $this->assertStringNotContainsString('sensitive-token', $raw, 'Token must not appear in plaintext on disk');
    }

    public function test_different_api_keys_use_separate_cache_files(): void
    {
        $cache1 = new TokenCache('key-aaa', 'secret-aaa', $this->cacheDir);
        $cache2 = new TokenCache('key-bbb', 'secret-bbb', $this->cacheDir);

        $cache1->put('token-for-aaa', 3600);

        $this->assertSame('token-for-aaa', $cache1->get());
        $this->assertNull($cache2->get(), 'Cache from key-aaa must not bleed into key-bbb');
    }
}
