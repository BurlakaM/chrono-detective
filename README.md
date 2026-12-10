# ChronoDetective

A detective game with a time machine. Symfony 8.2, microservices, Event Sourcing, cells.

## Getting started

You only need Docker Desktop.

```powershell
.\dev.ps1 setup
```

```powershell
.\dev.ps1 up
```

```powershell
.\dev.ps1 ci
```

| What | Address |
|---|---|
| the game in a browser | http://127.0.0.1:8080 |
| API (through Traefik) | http://127.0.0.1:8080/health |
| RabbitMQ UI | http://127.0.0.1:15672 (cell-a), http://127.0.0.1:15673 (cell-b); chrono / chrono_dev |
| Grafana (the "ChronoDetective: overview" dashboard) | http://127.0.0.1:3300 (admin / chrono_dev) |
| Prometheus | http://127.0.0.1:9090 |
| PostgreSQL | 127.0.0.1:5432 (cell-a), 127.0.0.1:5442 (cell-b) |

Play through one case over HTTP against the running stack:

```powershell
.\dev.ps1 smoke
```

## Cells

`.\dev.ps1 up` starts two independent cells (`cell-a`, `cell-b`: services, databases, queues, cache) and a shared gateway.
A new player lands in one of them, and their token (`cell-a.<hex>`) tells the gateway where to send requests.

Stop `cell-a`, check that `cell-b` still works, and bring it back:

```powershell
.\dev.ps1 failover
```

`docker compose` commands without `-p` apply to `cell-a`; add `-p cell-b` for the second one. Logs of a cell: `.\dev.ps1 logs -Cell cell-b`.
Details and limitations are in [ADR 0004](docs/adr/0004-cells.md).

## Game API

Address: `http://127.0.0.1:8080`. Every request except registration needs the `Authorization: Bearer <token>` header.

| Request | What it does |
|---|---|
| `POST /api/v1/players` | new player and token |
| `POST /api/v1/cases` | order a case (`preparing` first, then `open`) |
| `GET /api/v1/cases/{id}` | case state and file |
| `POST /api/v1/cases/{id}/inspections` | `{"locationId":"library","hour":"17:00"}` |
| `GET /api/v1/cases/{id}/evidence` | everything inspected so far |
| `POST /api/v1/cases/{id}/witnesses/{personId}/questions` | interrogation: `{"question":"Where were you at 21:15?"}`, the answer has `reply`, `mood`, `revealedFacts` |
| `POST /api/v1/cases/{id}/subscription` | Mercure token and topic for case updates |
| `POST /api/v1/cases/{id}/branches` | `{"personId":"petro","locationId":"workshop","time":"20:15"}`: intervene in the past, up to two branches per case |
| `GET /api/v1/cases/{id}/branches` | branches of the case and how many are left |
| `POST /api/v1/cases/{id}/branches/{branchId}/inspections` | inspection in an alternative timeline (the inspection budget is shared) |
| `GET /api/v1/cases/{id}/branches/{branchId}/evidence` | what the player saw in the branch |
| `POST /api/v1/cases/{id}/accusation` | `{"personId":"ivanna"}`, one attempt |

Undelivered messages:

```powershell
docker compose exec game php bin/console messenger:failed:show
```

## Frontend

After `.\dev.ps1 up` open http://127.0.0.1:8080: a map, a time slider, interrogation, an evidence board and time branches
(the "Timelines" tab: lead a person somewhere else, the world lives through an alternative day, and the comparison shows
the difference wherever you looked in both timelines).
Traefik serves `/api` and Mercure from `game` and the rest from Vite (`web/`, Vue 3 + TypeScript). Game state is kept in
`localStorage`, so the page can be reloaded in the middle of a case.

Frontend checks (types, vitest, build) are part of `.\dev.ps1 ci`. On their own:

```powershell
docker compose -f compose.edge.yaml run --rm --no-deps web sh -c "npm ci && npm run ci"
```

## Observability

Every API response has an `X-Trace-Id` header; the same id appears in the logs of `game`, `world` and `witness`
(`[trace <id>]` lines), because it travels through the `outbox` and RabbitMQ. A client may send its own `traceparent`.
The whole path of a request:

```powershell
.\dev.ps1 trace -TraceId 4bf92f3577b34da6a3ce929d0e0e4736
```

Grafana has a dashboard with HTTP requests and latency per service, RabbitMQ queue lengths, and LLM tokens, calls and
response time. Prometheus collects the metrics inside the compose network only. Details and limitations are in
[ADR 0003](docs/adr/0003-observability.md).

## Witnesses and the LLM

By default `LLM_PROVIDER=fake`: answers without network access, no key needed. To talk to Groq, create
`services/witness/.env.local` (it is in `.gitignore`):

```dotenv
LLM_PROVIDER=openai_compatible
LLM_API_KEY=your_key
```

Another OpenAI-compatible service (OpenAI, OpenRouter, a local Ollama) takes an env change only:

```dotenv
LLM_BASE_URL=http://host.docker.internal:11434/v1
LLM_MODEL_FAST=qwen3:8b
LLM_MODEL_SMART=qwen3:8b
LLM_STRUCTURED_OUTPUT=json_object
```

After changing env: `.\dev.ps1 up` (restarts both cells).

## Simulation without the game

Live through one day of a case and see the whole truth (spoilers):

```powershell
docker compose exec world php bin/console chrono:case:simulate clockmaker --seed=42
```

If PowerShell blocks the script: `powershell -ExecutionPolicy Bypass -File .\dev.ps1 up`.

Documentation: [plan](docs/PLAN.md), [coding rules](docs/CODING_RULES.md).
