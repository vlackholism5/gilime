<?php
declare(strict_types=1);
/**
 * Cache factory: returns RedisCache when Redis is available, else CacheNull.
 * SoT: docs/SOT/14_CONTRACTS_LOCK.md. Behavior identical when Redis unavailable.
 */
require_once __DIR__ . '/CacheInterface.php';
require_once __DIR__ . '/CacheNull.php';
require_once __DIR__ . '/RedisCache.php';

/**
 * @return CacheInterface RedisCache if extension loaded and connection succeeds, else CacheNull
 */
function get_route_cache(): CacheInterface {
  if (!extension_loaded('redis')) {
    return new CacheNull();
  }
  $host = getenv('REDIS_HOST') ?: (defined('REDIS_HOST') ? REDIS_HOST : '');
  $port = (int)(getenv('REDIS_PORT') ?: (defined('REDIS_PORT') ? REDIS_PORT : '6379'));
  if ($host === '') {
    return new CacheNull();
  }
  try {
    $redis = new \Redis();
    $connected = @$redis->connect($host, $port, 2.0);
    if (!$connected) {
      return new CacheNull();
    }
    $auth = getenv('REDIS_PASSWORD') ?: (defined('REDIS_PASSWORD') ? REDIS_PASSWORD : '');
    if ($auth !== '') {
      $redis->auth($auth);
    }
    return new RedisCache($redis);
  } catch (Throwable $e) {
    return new CacheNull();
  }
}
