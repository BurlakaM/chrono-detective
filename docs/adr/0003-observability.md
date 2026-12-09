# 0003. Спостереження без OpenTelemetry SDK

Дата: 2026-12-09. Статус: прийнято.

## Контекст

План згадував OpenTelemetry + Grafana. Потрібно було побачити шлях одного запиту через три сервіси й RabbitMQ
та мати дашборди латентності, черг і токенів LLM. Розширення `opentelemetry` для PHP збирається з PECL, а колектор і сховище
трейсів (Tempo) додають ще кілька контейнерів, яких для MVP забагато.

## Рішення

- **Trace ID у форматі W3C Trace Context.** `TraceContext` (32 hex) живе в кожному сервісі: HTTP-запит бере заголовок
  `traceparent` або створює новий trace id; відповідь повертає `X-Trace-Id`; внутрішні виклики `game → world/witness`
  шлють `traceparent`; `outbox.trace_id` і поле `traceId` конверта несуть його через RabbitMQ; `TraceMessageMiddleware`
  відновлює його на споживачі. Тому повідомлення, породжені обробкою повідомлення, лишаються в тому самому трейсі.
- **Логи.** `TracedLogger` декорує `logger` і ставить `[trace <id>]` перед кожним рядком, а консьюмери запущені з `-vv`,
  щоб логувати кожне оброблене повідомлення. Весь шлях запиту: `.\dev.ps1 trace -TraceId <id>`.
- **Метрики.** HTTP: вбудований модуль Caddy у FrankenPHP (`/metrics`, лише всередині мережі). Черги: плагін
  `rabbitmq_prometheus` (`/metrics/detailed?family=queue_coarse_metrics`). LLM: `witness` рахує виклики, токени й час
  у таблиці `llm_usage` (`MeteredLanguageModel`) і віддає їх на `/internal/metrics`.
- **Prometheus і Grafana** у compose, дашборд `infra/grafana/dashboards/chrono-overview.json` підключається провіженінгом.

## Наслідки

- Окремих span-ів і графа викликів немає: лише наскрізний id у логах. Якщо знадобиться, `traceparent` уже
  сумісний з OpenTelemetry, тож SDK і Tempo додаються без зміни протоколу.
- p95 латентності `game` включає довгі SSE-з'єднання Mercure, тому вона завищена; точніше розділення потребує
  окремого маршруту для хаба.
- `/metrics` не має автентифікації й не маршрутизується Traefik; у проді його треба лишити в закритій мережі.
