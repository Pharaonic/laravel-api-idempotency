## API Reference

### Route macro

| Method | Description | Returns |
| --- | --- | --- |
| `Route::...->idempotent(?int $ttl = null)` | Adds the idempotency middleware to the route. Throws `InvalidArgumentException` for an invalid TTL. | The same `Route` |
| `Route::resource(...)` / `apiResource(...)->idempotent(?int $ttl = null)` | The same for every route of the resource. | The same `PendingResourceRegistration` |

### Middleware

| Name | Description |
| --- | --- |
| `idempotent` | Alias of `EnsureIdempotency`; optional parameter `idempotent:{ttl}`. |
| `Pharaonic\Laravel\ApiIdempotency\Http\Middleware\EnsureIdempotency` | The middleware class, placed after authentication, route model binding and authorization in the router's priority. |
| `EnsureIdempotency::withoutEvents(callable $callback): mixed` | Runs the callback without dispatching the package's events and returns its result. See [Events and Logs](#events). |

### Contracts and classes

| Class | Description |
| --- | --- |
| `Contracts\ScopeResolver` | `resolve(Request $request): ?string`, the key space of a request. |
| `Scopes\AuthenticatedUser` | Default resolver: the authenticated user's class and identifier. |
| `Exceptions\IdempotencyException` | Refused request. `errorCode(): string`, `localizedMessage(): string`, `getStatusCode(): int`, `getHeaders(): array`, `response(): JsonResponse` (the JSON the package sends), and one constant per code. `render()` is the hook Laravel's exception handler calls; use `response()` in your own code. |
| `Events\IdempotentRequestReserved` | `$request`, `$key` |
| `Events\IdempotentRequestReplayed` | `$request`, `$key` |
| `Events\IdempotentRequestRejected` | `$request`, `$key`, `$reason` |
| `Events\IdempotentRequestUnresolved` | `$request`, `$key`, `$reason` |

All classes are in the `Pharaonic\Laravel\ApiIdempotency` namespace.

### Artisan

| Command | Description |
| --- | --- |
| `idempotency:prune` | Counts expired completed records of the database store. The Redis store needs no pruning. |
| `--apply` | Deletes them. |
| `--unresolved` | Also expired `unknown` and abandoned `processing` records. |

### Table

`idempotency_keys`: `storage_key` (primary), `request_fingerprint`, `state` (`processing`, `completed`, `unknown`), `owner_token`, `method`, `route`, `created_at`, `lease_expires_at`, `expires_at` (indexed), `completed_at`, `response_status`, `response_headers`, `response_body`. Times are Unix timestamps.

### Publish tags

| Tag | Publishes |
| --- | --- |
| `api-idempotency-config`, `pharaonic-config` | `config/pharaonic/api-idempotency.php` |
| `api-idempotency-migrations`, `pharaonic-migrations` | The migration, to `database/migrations` |
| `api-idempotency-translations`, `pharaonic-translations` | The English and Arabic messages, to `resources/lang/vendor/api-idempotency` |
| `pharaonic`, `laravel-api-idempotency` | All three |

### Configuration

| Key | Type |
| --- | --- |
| `store.driver` | `'database'` or `'redis'` |
| `store.connection` | `?string` |
| `store.table` | `string` |
| `store.prefix` | `string` |
| `events` | `bool` |
| `ttl` | `int`, seconds |
| `lease` | `int`, seconds |
| `scope` | `class-string<ScopeResolver>` |
| `max_response_bytes` | `int` |

See [Configuration](#configuration) for defaults.

### Translations

`api-idempotency::messages`, one line per error code without its `idempotency_` prefix: `key_missing`, `key_invalid`, `key_conflict`, `in_progress`, `outcome_unknown`, `unauthenticated`, `request_unsupported`, `request_invalid`, `store_unavailable`. English and Arabic ship with the package.
