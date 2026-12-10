# 0003. Observability without the OpenTelemetry SDK

Date: 2026-12-09. Status: accepted.

## Context

The plan mentioned OpenTelemetry + Grafana. We needed to see the path of one request through three services and
RabbitMQ and to have dashboards for latency, queues and LLM tokens. The PHP `opentelemetry` extension is built from
PECL, and a collector plus a trace store (Tempo) add several more containers, which is too much for the MVP.

## Decision

- **Trace ID in the W3C Trace Context format.** `TraceContext` (32 hex) lives in every service: an HTTP request takes
  the `traceparent` header or creates a new trace id; the response returns `X-Trace-Id`; internal calls
  `game → world/witness` send `traceparent`; `outbox.trace_id` and the envelope's `traceId` field carry it through
  RabbitMQ; `TraceMessageMiddleware` restores it on the consumer. So messages produced while handling a message stay
  in the same trace.
- **Logs.** `TracedLogger` decorates `logger` and puts `[trace <id>]` before every line, and consumers run with `-vv`
  to log every handled message. The whole path of a request: `.\dev.ps1 trace -TraceId <id>`.
- **Metrics.** HTTP: the built-in Caddy module in FrankenPHP (`/metrics`, inside the network only). Queues: the
  `rabbitmq_prometheus` plugin (`/metrics/detailed?family=queue_coarse_metrics`). LLM: `witness` counts calls, tokens
  and time in the `llm_usage` table (`MeteredLanguageModel`) and serves them at `/internal/metrics`.
- **Prometheus and Grafana** in compose, the `infra/grafana/dashboards/chrono-overview.json` dashboard is provisioned.

## Consequences

- There are no separate spans or call graph: only a shared id in the logs. If needed, `traceparent` is already
  compatible with OpenTelemetry, so the SDK and Tempo can be added without changing the protocol.
- The p95 latency of `game` includes the long Mercure SSE connections, so it is inflated; separating them needs a
  dedicated route for the hub.
- `/metrics` has no authentication and is not routed by Traefik; in production it must stay on a closed network.
