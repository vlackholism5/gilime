# OPS — Cache policy (Redis + fallback)

## Purpose

Defines cache key namespaces, TTL, and failure behaviour. SoT: docs/SOT/14_CONTRACTS_LOCK.md. When Redis is unavailable, behaviour is identical (fallback to no-cache).

---

## Key namespaces

| Prefix | Usage | Example |
|--------|--------|--------|
| **ROUTE** | Route search results | `ROUTE:{from}:{to}:{issue_context_id\|none}:{mode}` |
| **AUTO** | Autocomplete (future) | `AUTO:{query_prefix}` |
| **HOME** | Home bootstrap (future) | `HOME:{region}` |

Current implementation uses **ROUTE** only (RouteService). AUTO and HOME are reserved for future use.

---

## TTL

| Key prefix | TTL (seconds) | Note |
|------------|----------------|------|
| ROUTE | 300 | 5 minutes; same request params → cache hit |
| AUTO | (future) | e.g. 600 |
| HOME | (future) | e.g. 60 |

---

## Failure behaviour

- **Redis extension missing:** Factory returns `CacheNull`; no cache read/write. API behaviour unchanged.
- **Redis connection fails (host/port/auth):** Factory returns `CacheNull`. API behaviour unchanged.
- **Redis available, then connection drops mid-request:** `RedisCache::get` returns `null` on throw; `RedisCache::set` catches and no-ops. RouteService continues with computed result; next request may compute again.
- **No env/config:** If `REDIS_HOST` is not set or empty, factory returns `CacheNull`.

---

## Configuration

- `REDIS_HOST` — set to enable Redis (e.g. `127.0.0.1` or `redis`). Empty or unset → CacheNull.
- `REDIS_PORT` — optional; default `6379`.
- `REDIS_PASSWORD` — optional; if set, used for `AUTH`.

Or define `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` in `app/inc/config/config.local.php`.

---

## Future: issue_version invalidation

To avoid serving stale route results after an issue or its targets change:

- Include **issue_version** (or issue updated_at hash) in ROUTE key, e.g.  
  `ROUTE:{from}:{to}:{issue_context_id}:{issue_version}:{mode}`.
- When issue or issue_targets are updated, bump version or change hash so existing ROUTE keys are no longer hit.
- Alternatively: delete keys by pattern when issue is updated (e.g. `ROUTE:*:*:issue_123:*`) if Redis supports it.

---

## Verification

- **Redis off:** Do not set `REDIS_HOST`. Call `POST v1/routes/search` with same body twice; both return 200 and computed `routes` (no `from_cache: true`). No Redis dependency.
- **Redis on:** Set `REDIS_HOST=127.0.0.1` (and ensure Redis is running). First request returns 200 with computed result; second request with same body returns 200 with `from_cache: true` in response data. Optional: check Redis with `redis-cli GET "ROUTE:..."` or log cache hit in app.
