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

Якщо PowerShell блокує скрипт: `powershell -ExecutionPolicy Bypass -File .\dev.ps1 up`.

Документація: [план](docs/PLAN.md), [правила коду](docs/CODING_RULES.md).
