## Upgrade Guide

### From 12.1 to 12.2

No code changes are needed.

- **Custom table or connection.** The migration now creates its table on `store.connection` with the name in `store.table`. Before 12.2 it always created `idempotency_keys` on the default connection, so a custom `store.table` or `store.connection` made every idempotent request fail with `503 idempotency_store_unavailable`. If you set either option, create the table where the configuration points: roll back and run the published migration again, or move the table yourself. With the defaults nothing changes.
- **Events switch.** A new `events` option (default `true`) and `EnsureIdempotency::withoutEvents()` turn the package's events off. A published configuration file without the key keeps dispatching them.
- **Published configuration.** The options in `config/api-idempotency.php` are now ordered store, events, retention, scope, response size. The keys are the same; republishing is optional.

### From 12.0 to 12.1

No code changes are needed. Error messages are translated: in a locale other than English the `message` of a refused request is sent in that locale when the package has a line for it (Arabic ships with the package). The `code` and `getMessage()` stay the same. Publish the translations with the `api-idempotency-translations` tag to change a line.

An application's own `$exceptions->render()` callback (in `bootstrap/app.php`) for `IdempotencyException`, or one for every exception, now runs before the package renders its JSON. If you registered one expecting it to be ignored, remove it.
