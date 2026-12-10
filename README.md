# ChronoDetective

Детектив із машиною часу. Symfony 8.2, мікросервіси, Event Sourcing, cells. Гра англійською, документація українською.

## Запуск

Потрібен лише Docker Desktop.

```powershell
.\dev.ps1 setup
```

```powershell
.\dev.ps1 up
```

```powershell
.\dev.ps1 ci
```

| Що | Адреса |
|---|---|
| гра в браузері | http://127.0.0.1:8080 |
| API (через Traefik) | http://127.0.0.1:8080/health |
| RabbitMQ UI | http://127.0.0.1:15672 (cell-a), http://127.0.0.1:15673 (cell-b); chrono / chrono_dev |
| Grafana (дашборд «ChronoDetective: огляд») | http://127.0.0.1:3300 (admin / chrono_dev) |
| Prometheus | http://127.0.0.1:9090 |
| PostgreSQL | 127.0.0.1:5432 (cell-a), 127.0.0.1:5442 (cell-b) |

Пройти одну справу через HTTP на запущеному стеку:

```powershell
.\dev.ps1 smoke
```

## Комірки

`.\dev.ps1 up` піднімає дві незалежні комірки (`cell-a`, `cell-b`: сервіси, бази, черги, кеш) і спільний шлюз.
Новий гравець потрапляє в одну з них, а його токен (`cell-a.<hex>`) каже шлюзу, куди слати запити.

Зупинити `cell-a`, перевірити, що `cell-b` працює, і повернути її:

```powershell
.\dev.ps1 failover
```

Команди `docker compose` без `-p` стосуються `cell-a`; для другої додайте `-p cell-b`. Логи комірки: `.\dev.ps1 logs -Cell cell-b`.
Подробиці й обмеження в [ADR 0004](docs/adr/0004-cells.md).

## API гри

Адреса: `http://127.0.0.1:8080`. Усі запити, крім реєстрації, з заголовком `Authorization: Bearer <token>`.

| Запит | Що робить |
|---|---|
| `POST /api/v1/players` | новий гравець і токен |
| `POST /api/v1/cases` | замовити справу (спершу `preparing`, далі `open`) |
| `GET /api/v1/cases/{id}` | стан і матеріали справи |
| `POST /api/v1/cases/{id}/inspections` | `{"locationId":"library","hour":"17:00"}` |
| `GET /api/v1/cases/{id}/evidence` | усе, що вже оглянуто |
| `POST /api/v1/cases/{id}/witnesses/{personId}/questions` | допит: `{"question":"Where were you at 21:15?"}`, у відповіді `reply`, `mood`, `revealedFacts` |
| `POST /api/v1/cases/{id}/subscription` | токен і тема Mercure для оновлень справи |
| `POST /api/v1/cases/{id}/branches` | `{"personId":"petro","locationId":"workshop","time":"20:15"}`: втрутитися в минуле, до двох гілок на справу |
| `GET /api/v1/cases/{id}/branches` | гілки справи й скільки їх лишилось |
| `POST /api/v1/cases/{id}/branches/{branchId}/inspections` | огляд в альтернативній історії (бюджет оглядів спільний) |
| `GET /api/v1/cases/{id}/branches/{branchId}/evidence` | що гравець бачив у гілці |
| `POST /api/v1/cases/{id}/accusation` | `{"personId":"ivanna"}`, одна спроба |

Недоставлені повідомлення:

```powershell
docker compose exec game php bin/console messenger:failed:show
```

## Фронтенд

Після `.\dev.ps1 up` відкрийте http://127.0.0.1:8080: карта, повзунок часу, допит, дошка доказів і гілки часу (вкладка «Гілки часу»: відведіть людину в інше місце, світ проживе альтернативну добу, а порівняння покаже різницю там, де ви дивилися в обох історіях).
Traefik віддає `/api` і Mercure з `game`, решту з Vite (`web/`, Vue 3 + TypeScript). Стан гри лежить у `localStorage`,
тож сторінку можна перезавантажити посеред справи.

Перевірки фронтенду (типи, vitest, збірка) входять у `.\dev.ps1 ci`. Окремо:

```powershell
docker compose -f compose.edge.yaml run --rm --no-deps web sh -c "npm ci && npm run ci"
```

## Спостереження

Кожна відповідь API має заголовок `X-Trace-Id`; той самий id стоїть у логах `game`, `world` і `witness` (рядки `[trace <id>]`), бо він іде
через `outbox` і RabbitMQ. Клієнт може передати власний `traceparent`. Весь шлях запиту:

```powershell
.\dev.ps1 trace -TraceId 4bf92f3577b34da6a3ce929d0e0e4736
```

У Grafana є дашборд: запити й латентність HTTP за сервісами, довжина черг RabbitMQ, токени, виклики й час відповіді LLM.
Метрики збирає Prometheus лише всередині мережі compose. Деталі й обмеження в [ADR 0003](docs/adr/0003-observability.md).

## Свідки й LLM

За замовчуванням `LLM_PROVIDER=fake`: відповіді без мережі, ключ не потрібен. Щоб говорити з Groq, створіть
`services/witness/.env.local` (він у `.gitignore`):

```dotenv
LLM_PROVIDER=openai_compatible
LLM_API_KEY=ваш_ключ
```

Інший OpenAI-сумісний сервіс (OpenAI, OpenRouter, локальна Ollama) змінюється лише в env:

```dotenv
LLM_BASE_URL=http://host.docker.internal:11434/v1
LLM_MODEL_FAST=qwen3:8b
LLM_MODEL_SMART=qwen3:8b
LLM_STRUCTURED_OUTPUT=json_object
```

Після зміни env: `.\dev.ps1 up` (перезапускає обидві комірки).

## Симуляція без гри

Прожити одну добу справи й побачити всю правду (зі спойлерами):


```powershell
docker compose exec world php bin/console chrono:case:simulate clockmaker --seed=42
```

Якщо PowerShell блокує скрипт: `powershell -ExecutionPolicy Bypass -File .\dev.ps1 up`.

Документація: [план](docs/PLAN.md), [правила коду](docs/CODING_RULES.md).
