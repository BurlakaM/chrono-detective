# 0004. Cells and routing

Date: 2026-12-10. Status: accepted.

## Context

Stopping one cell must not affect cases in another. The plan proposed a `case_id → cell` router. But a player and
their cases already live in the `game` database of one cell: a `case_id → cell` mapping table would not remove that,
and would become shared state without which no cell works.

## Decision

- **A cell** is a compose project (`cell-a`, `cell-b`) with one and the same `compose.yaml`: `world`, `witness`,
  `game` with their workers and their own PostgreSQL, RabbitMQ and Redis. Each has its own network, cells do not see
  each other. They differ only in the `infra/cells/<cell>.env` file.
- **Shared** (`compose.edge.yaml`): Traefik, frontend, Prometheus, Grafana. They join the networks of both cells and
  address them by names that include the cell (`game-cell-a`).
- **The player's token carries the cell:** `cell-a.<hex>`. Traefik routes by the `Authorization` header, so the cell
  of a case follows from its owner, without a database or a separate service. Each cell has its own Mercure hub, and
  its token does not name the cell, so the path does: `/cells/cell-a/.well-known/mercure`.
- **New players** are spread across healthy cells (`/health` check).

## Consequences

- Players of a stopped cell get 502 until it comes back; no data is lost. Players do not move between cells.
- `/health` checks only the `game` web process. If only the database of a cell is down, new players can still land
  there.
- Traefik remains a shared point of failure.
- The LLM rate limiter lives in each cell's Redis while the Groq key is shared: together the cells can exceed the
  provider limit. Witnesses then give a template answer; in production the limit has to be divided between cells or
  each cell given its own key.
- A third cell: an env file, routers in `infra/traefik/routes.yaml`, a network in `compose.edge.yaml`, targets in
  `infra/prometheus/prometheus.yml` and a name in `dev.ps1`.
- Tokens issued before this decision are no longer accepted.
