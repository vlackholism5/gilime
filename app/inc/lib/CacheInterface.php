<?php
declare(strict_types=1);
/**
 * Cache interface for route/search and other API caching. SoT: docs/SOT/12_API_V1_MVP_SPEC.md
 * Beta: Redis implementation; MVP: CacheNull (no-op).
 */

interface CacheInterface {
  /**
   * @return mixed|null Decoded value or null if miss
   */
  public function get(string $key);

  /**
   * @param mixed $value Must be JSON-serializable
   */
  public function set(string $key, $value, int $ttlSeconds): void;
}
