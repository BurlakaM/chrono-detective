# 0001. Mercure without `symfony/mercure-bundle`

Date: 2026-12-09. Status: accepted.

## Context

The player has to learn that a case has opened without polling the server. The Mercure hub is built into FrankenPHP,
so no separate service is needed. Stage 4 revealed two things:

1. The `symfony/mercure-bundle` 0.4.3 bundle generates `config/reference.php` and `config/schema.json` with
   non-deterministic content (the `// Default: null` line jumps between fields). In debug mode these files are tracked
   as resources, the container cache is always stale, and every kernel boot rebuilds the container: the `game` tests
   grew from 6 to 180 seconds.
2. The Mercure 1.x hub (FrankenPHP 1.14) rejects the tokens issued by `symfony/mercure` 0.7 and the bundle:
   it needs `typ: at+jwt`, `iss`, `aud` (an absolute URL), `exp` and `authorization_details`.
   The `authorization` URL parameter was removed and `topic` was replaced by `match`.

## Decision

- Use only the `symfony/mercure` component (the `Hub` class) and `lcobucci/jwt`, without the bundle.
- `MercureTokens` in `game/Infrastructure` issues RFC 9068 tokens itself. `iss` and `aud`
  (`MERCURE_RESOURCE_IDENTIFIER`) come from configuration; `aud` is pinned because the hub is reachable both from
  inside the network and from outside.
- Subscriptions are private: topic `/cases/{id}`, a player token for one case, 1 hour. It can only be obtained for
  one's own case.
- The browser listens with `fetch` and an `Authorization` header: `EventSource` cannot send headers.
- Publishing is best effort: a hub failure is only logged, and the client falls back to polling.

## Consequences

- The hub config lives in `infra/docker/game/Caddyfile` (a copy of the stock one with `mercure` enabled).
- The real `MERCURE_JWT_SECRET` (32 bytes minimum) is set in `.env.local` or an environment variable.
- If the bundle gets fixed, this ADR can be revisited.
