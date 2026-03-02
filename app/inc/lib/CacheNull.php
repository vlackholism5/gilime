<?php
declare(strict_types=1);
/**
 * No-op cache (MVP default). SoT: cache hook at start/end of routes/search; Redis in Beta.
 */
require_once __DIR__ . '/CacheInterface.php';

class CacheNull implements CacheInterface {
  public function get(string $key) {
    return null;
  }

  public function set(string $key, $value, int $ttlSeconds): void {
    // no-op
  }
}
