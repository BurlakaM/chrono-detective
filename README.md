# ChronoDetective

Детектив із машиною часу. Symfony 8.2, мікросервіси, Event Sourcing, cells.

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
| game (через Traefik) | http://127.0.0.1:8080/health |
| RabbitMQ UI | http://127.0.0.1:15672 (chrono / chrono_dev) |
| PostgreSQL | 127.0.0.1:5432 |

Пройти одну справу через HTTP на запущеному стеку:

```powershell
.\dev.ps1 smoke
```

## API гри

Адреса: `http://127.0.0.1:8080`. Усі запити, крім реєстрації, з заголовком `Authorization: Bearer <token>`.

| Запит | Що робить |
|---|---|
| `POST /api/v1/players` | новий гравець і токен |
| `POST /api/v1/cases` | замовити справу (спершу `preparing`, далі `open`) |
| `GET /api/v1/cases/{id}` | стан і матеріали справи |
| `POST /api/v1/cases/{id}/inspections` | `{"locationId":"library","hour":"17:00"}` |
| `GET /api/v1/cases/{id}/evidence` | усе, що вже оглянуто |
| `POST /api/v1/cases/{id}/accusation` | `{"personId":"ivanna"}`, одна спроба |

Недоставлені повідомлення:

```powershell
docker compose exec game php bin/console messenger:failed:show
```

## Симуляція без гри

Прожити одну добу справи й побачити всю правду (зі спойлерами):


```powershell
docker compose exec world php bin/console chrono:case:simulate clockmaker --seed=42
```

Якщо PowerShell блокує скрипт: `powershell -ExecutionPolicy Bypass -File .\dev.ps1 up`.

Документація: [план](docs/PLAN.md), [правила коду](docs/CODING_RULES.md).
