## AI Ready

API Idempotency is AI ready. It ships [Laravel Boost](https://laravel.com/docs/boost) resources, so the coding agent in your application (Claude Code, Cursor, Codex, Copilot, Gemini CLI, Junie…) knows how to use the package.

### Install

With Laravel Boost in your application, run:

```bash title="Terminal" no-line-numbers
php artisan boost:install
```

Boost lists the packages in `vendor/` that ship Boost resources: select `pharaonic/laravel-api-idempotency`, and Boost adds its guideline and, with Boost 2, its skill for the agents you choose. With `--no-interaction`, Boost installs only the packages already listed in `boost.json` (`"packages"` with Boost 2, `"guidelines"` with Boost 1).

| Your application | Boost release | Installed from this package |
| --- | --- | --- |
| Laravel 12.41.1 or later | Boost 2.x | The guideline and the `api-idempotency-development` skill |
| Laravel 12.41.1 or later | Boost 1.x (1.8 or later) | The guideline only: Boost 1 has no package skills |

Earlier Laravel 12 releases have no Boost release that installs package resources.

After updating the package, refresh them with:

```bash title="Terminal" no-line-numbers
php artisan boost:update
```

### What the Agent Learns

| Resource | Loaded | Covers |
| --- | --- | --- |
| Guideline (`resources/boost/guidelines/core.blade.php`) | In every session | Marking routes with `->idempotent()`, the `Idempotency-Key` contract, scopes, what is stored and replayed, and the limits of idempotency |
| Skill `api-idempotency-development` (Boost 2) | When the agent works on idempotent endpoints | The macro and middleware, every configuration key, scope resolvers, outcomes, error codes, events, pruning, pitfalls and testing |

:::tip Keep Them Current
Add `@php artisan boost:update --ansi` to your Composer `post-update-cmd` scripts so the agent always matches the installed release.
:::
