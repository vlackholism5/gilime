<?php
declare(strict_types=1);
/**
 * Redis cache implementation (CacheInterface). SoT: docs/SOT/14_CONTRACTS_LOCK.md
 * Requires PHP redis extension. Use cache_factory for safe fallback when Redis unavailable.
 */
require_once __DIR__ . '/CacheInterface.php';

class RedisCache implements CacheInterface {
  /** @var \Redis */
  private $redis;

  public function __construct(\Redis $redis) {
    $this->redis = $redis;
  }

  /** @return mixed|null */
  public function get(string $key) {
    try {
      $raw = $this->redis->get($key);
      if ($raw === false || $raw === null) return null;
      $dec = json_decode($raw, true);
      return $dec;
    } catch (Throwable $e) {
      return null;
    }
  }

  public function set(string $key, $value, int $ttlSeconds): void {
    try {
      $this->redis->setex($key, $ttlSeconds, json_encode($value, JSON_UNESCAPED_UNICODE));
    } catch (Throwable $e) {
      // no-op on write failure; next request will compute
    }
  }
}
