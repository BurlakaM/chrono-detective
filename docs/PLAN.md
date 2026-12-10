# ChronoDetective: план реалізації

Станом на 2026-12-10. Правила коду: [CODING_RULES.md](CODING_RULES.md).

## 1. Що будуємо

Детектив із машиною часу. У містечку живуть персонажі, стається злочин. Гравець перемотує час, збирає докази, допитує свідків і називає винного. Він може втрутитися в минуле й отримати альтернативну гілку подій.

**Мова гри:** англійська (інтерфейс, сценарій, відповіді свідків): так немає проблем із родом і відмінками, які модель плутала українською. Документація й коментарі лишаються українською.

**Головне правило гри:** правду визначає симуляція, а не LLM. Модель лише озвучує те, що персонаж знає.

**MVP:** одна справа, 5 персонажів, 6 локацій, одна доба ігрового часу, допит свідків, звинувачення. Без гілок часу (вони на етапі 5).

## 2. Стек

| Що | Вибір |
|---|---|
| Мова, фреймворк | PHP 8.4, Symfony 8.2 |
| Сервер | FrankenPHP (з вбудованим Mercure) |
| Дані | PostgreSQL (події, outbox, проєкції) |
| Черги | RabbitMQ + Symfony Messenger |
| Кеш, rate limit | Redis |
| Шлюз | Traefik |
| LLM | Groq через власну абстракцію |
| Фронтенд | Vue 3 + TypeScript |
| Якість | PHPStan 2, PHP-CS-Fixer, Deptrac, PHPUnit |
| Спостереження | власний trace id (W3C `traceparent`), Prometheus + Grafana ([ADR 0003](adr/0003-observability.md)) |
| Запуск | Docker Compose: дві комірки й спільний шлюз |

- Локальний PHP в OSPanel має версію 8.2, а Symfony 8.2 вимагає 8.4. Тому все запускається в Docker, OSPanel не потрібен.
- Symfony 8.2 підтримується до липня 2027. Далі оновлення на 8.3 і 8.4 LTS.
- API Platform і gRPC у MVP не беремо: API малий, а звичайні контролери краще показують CQRS.

## 3. Архітектура

### 3.1 Сервіси

| Сервіс | Відповідає за | Модель даних |
|---|---|---|
| `world` | симуляція, event store, гілки часу | Event Sourcing |
| `witness` | пам'ять персонажів, допит, LLM | звичайні таблиці + події відповідей |
| `game` | гравці, справи, докази, звинувачення, API для фронту | CQRS-проєкції |

Кожен сервіс має власну базу (на старті окремі бази в одному PostgreSQL). Сервіси не читають чужі таблиці.

```
Vue ──> Traefik ──> game ──HTTP──> witness ──> LLM (Groq)
                     ^                ^
                     └── RabbitMQ ────┘
                             ^
                           world (event store + outbox)
```

Допит і перевірка звинувачення йдуть синхронним HTTP-запитом, бо гравець чекає на відповідь. Усе інше передається подіями.

### 3.2 Cells

**Cell** це повна копія стека (3 сервіси, бази, черги), яка обслуговує багато справ. Окрема копія на кожну справу коштувала б надто дорого.

- З першого дня кожне повідомлення несе `cell_id` і `case_id`.
- Етапи 0–6 працюють з однією коміркою.
- Етап 7 піднімає другу (`docker compose -p cell-b`); шлюз маршрутизує за токеном гравця (див. [ADR 0004](adr/0004-cells.md)).

### 3.3 Event store

Власна тонка реалізація на DBAL (для навчання; готова альтернатива: `patchlevel/event-sourcing`).

```
events(global_position, stream_id, version, event_type, payload jsonb,
       metadata jsonb, occurred_at, UNIQUE(stream_id, version))
outbox(id, event_type, payload, created_at, published_at, attempts)
inbox(message_id PRIMARY KEY, processed_at)   -- у споживачів
```

- `UNIQUE(stream_id, version)` дає оптимістичне блокування.
- Подія та запис в outbox пишуться в одній транзакції.
- Один relay-процес на сервіс чекає publisher confirm і лише тоді ставить `published_at`.
- Споживачі ідемпотентні завдяки `inbox`.

### 3.4 Детермінізм і гілки часу

- У домені немає `new DateTimeImmutable()` і `random_int()`. Ігровий час є станом агрегата.
- `SeededRandom` не має стану: вибір залежить лише від seed і ключа (персонаж, час), тому втручання в долю одного не зсуває вибір інших.
- Подія `CaseStarted` містить увесь сценарій і розгадку. Назовні `world` віддає лише відфільтровані інтеграційні події.
- Гілка = новий потік із `parent_branch_id` і `fork_version`: читаємо батьківські події до точки розгалуження, далі власні.
- **Відповіді LLM зберігаються як події.** Replay ніколи не викликає модель повторно.

## 4. Абстракція LLM

### 4.1 Два рівні

```
Application:    WitnessVoice          "відповісти на питання, знаючи лише X"
                     │
Infrastructure: LlmWitnessVoice       збирає промпт, перевіряє відповідь
                     │
                LanguageModel         "згенерувати відповідь"
                     ├── OpenAiCompatibleModel   Groq, OpenAI, OpenRouter, Ollama
                     ├── AnthropicModel          (пізніше, інший протокол)
                     └── FakeLanguageModel       тести, без мережі
```

```php
interface LanguageModel
{
    /** @throws LanguageModelUnavailable|InvalidModelOutput */
    public function complete(CompletionRequest $request): CompletionResult;
}

final readonly class CompletionRequest
{
    /** @param list<ChatMessage> $messages */
    public function __construct(
        public ModelTier $tier,          // Fast | Smart, а не назва моделі
        public string $systemPrompt,
        public array $messages,
        public ?JsonSchema $schema,
        public int $maxOutputTokens,
    ) {
    }
}

final readonly class CompletionResult
{
    public function __construct(
        public string $content,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
    ) {
    }
}
```

Назви моделей і провайдерів існують тільки в конфігурації та адаптерах.

### 4.2 Перемикання

```dotenv
LLM_PROVIDER=openai_compatible
LLM_BASE_URL=https://api.groq.com/openai/v1
LLM_API_KEY=            # лише в .env.local, не в git
LLM_MODEL_FAST=openai/gpt-oss-20b
LLM_MODEL_SMART=openai/gpt-oss-120b
LLM_STRUCTURED_OUTPUT=strict    # strict | json_object
```

- Інший OpenAI-сумісний сервіс: міняємо лише env.
- Інший протокол: новий адаптер і один рядок у фабриці. Домен не змінюється.

Адаптер пишемо на `symfony/http-client`. Symfony AI має generic-міст, але зараз він у версії 1.0.0-BETA1. Його можна додати пізніше як ще один адаптер.

### 4.3 Декоратори навколо `LanguageModel`

1. Логування і лічильник токенів (без ключів і повних промптів у prod).
2. Rate limiter (Redis), щоб не впиратися в 429.
3. Retry з урахуванням заголовка `retry-after`.
4. Перевірка відповіді за JSON-схемою, одна повторна спроба.
5. Fallback на другого провайдера, а якщо його немає, шаблонна відповідь "I don't want to talk right now".

### 4.4 Захист від витоку розгадки

- У промпт потрапляє тільки те, що персонаж знає. Повної правди там немає.
- Злочинець отримує свою легенду, а не опис злочину, тому "зізнатися" через хитре питання йому нічим.
- Кожен свідок пам'ятає, де був і що робив у момент злочину. Легенда винного має ту саму форму: якби такий спогад був лише в нього, він видавав би себе першим же питанням. Заняття задані в `evening` сценарію.
- Питання гравця передається лише як повідомлення користувача, ніколи не вставляється в системний промпт.
- Відповідь за схемою: `{ "reply": string, "mood": string, "revealedFactIds": string[] }`. Докази відкриваються тільки для ID, які справді є в знаннях персонажа.

### 4.5 Особливості Groq

- Модель `gpt-oss-20b` і `gpt-oss-120b` підтримують strict JSON Schema. Усі поля мають бути в `required`, а кожен об'єкт мати `additionalProperties: false`.
- Зі structured outputs немає стримінгу, тому показуємо "свідок думає…".
- Не передавати `logprobs`, `logit_bias`, `top_logprobs`, `messages[].name`; `n` лише 1.
- Llama 3.x з серпня 2026 вимкнені на free та developer тарифах.
- Ліміти в документації: 30 запитів/хв, 1 000/добу, 8 000 токенів/хв, 200 000 токенів/добу. Сторінка неоднозначна щодо тарифу.
- **Перевірити в консолі Groq:** сторонній блог пише про зменшення free-лімітів з 14 грудня 2026 (10/хв, 100/добу). В офіційних сторінках, які я прочитав, цього немає.
- Бюджет: один допит до 1 500 токенів, історія діалогу обрізається.
- Українська в `gpt-oss-20b` виявилась ненадійною (рід, відмінки), тому свідки відповідають англійською.
- `400 json_validate_failed` означає, що модель не вклалася в схему: такий виклик повторюється один раз.

## 5. Структура репозиторію

```
symphony/
├── services/
│   ├── world/    src/{Simulation,Shared}, scenarios/
│   ├── witness/  src/{Interrogation,Llm,Shared}
│   └── game/     src/{Investigation,Player,Shared}
├── contracts/    приклади інтеграційних повідомлень
├── web/          Vue
├── infra/
│   ├── cells/        env-файл кожної комірки
│   ├── docker/       образ PHP, Caddyfile для game
│   ├── traefik/      маршрути між комірками
│   ├── prometheus/   цілі метрик
│   ├── grafana/      дашборд і джерело даних
│   ├── postgres/     створення баз
│   └── *.ps1, *.sh   smoke, failover, перевірка шарів
├── docs/             план, правила, adr/
├── compose.yaml      одна комірка: сервіси, воркери, бази, брокер, кеш
├── compose.edge.yaml спільне: Traefik, web, Prometheus, Grafana
└── dev.ps1           команди розробки (make на Windows не потрібен)
```

Спільного PHP-коду між сервісами немає, крім технічних дрібниць. Домен ніколи не шариться: сервіси домовляються через `contracts/`. Технічний код (обмін повідомленнями, трасування) скопійований у кожен сервіс, якому він потрібен.

## 6. Етапи

### Етап 0. Скелет
- [x] `git init`, `.gitignore`, `CLAUDE.md` з посиланням на правила
- [x] Compose: PostgreSQL, RabbitMQ, Redis, Traefik
- [x] Шаблон сервісу: Symfony 8.2 + FrankenPHP, `/health`
- [x] PHPStan, CS-Fixer, Deptrac, PHPUnit, `dev.ps1 ci`, workflow GitHub Actions (на GitHub ще не запускався)

**Готово:** `.\dev.ps1 up` піднімає все, `.\dev.ps1 ci` зелений, навмисне порушення шарів ламає перевірку.

### Етап 1. Світ
- [x] Агрегат `CaseWorld`: старт, тік, переміщення, дія, злочин
- [x] Event store на DBAL, конфлікт версій
- [x] `GameTime`, `SeededRandom` (замість портів `GameClock` і `RandomSource`)
- [x] Один сценарій справи у YAML (`clockmaker`, злочинець залежить від seed)

**Готово:** однаковий seed дає однакову послідовність подій (тест).

### Етап 2. Події та гра
- [x] Outbox, relay, inbox, retry, dead letter
- [x] Проєкції в `game`: матеріали справи, спостереження, докази
- [x] Deptrac у `game`: `deptrac.contexts.yaml`, контексти `Investigation` і `Player` не імпортують один одного
- [x] API: гравець, почати справу, оглянути локацію в обрану годину, звинуватити
- [x] Команда перебудови проєкцій (`chrono:projections:rebuild`)

**Готово:** справу можна пройти через HTTP; повторна доставка не дублює дані.

Рішення етапу 2:

- `world` проживає всю добу одразу й шле одне повідомлення `world.case_recorded.v1`. Гравець "перемотує час", обираючи годину огляду.
- У записі немає розгадки, а місце злочину з моменту злочину не спостерігається.
- Гравець має 15 оглядів і одне звинувачення.
- Звинувачення перевіряється синхронним HTTP-запитом `game → world` (друге місце з HTTP, крім допиту): правду знає лише `world`.
- У `contracts/` лежать приклади повідомлень замість JSON-схем; їх перевіряють тести обох сторін.

### Етап 3. Свідки та LLM
- [x] Перевірка мови на моделях Groq (`gpt-oss-20b`, 2026-12-10): українською модель плутала рід, відмінки й пропускала факти, тому гру перекладено англійською
- [x] `LanguageModel`, `OpenAiCompatibleModel`, `FakeLanguageModel`
- [x] Декоратори з 4.3 (логування, rate limiter, retry, перевірка схеми; замість другого провайдера шаблонна відповідь)
- [x] Знання персонажів із подій світу, допит, брехня злочинця
- [x] Контрактні тести, які проходить кожен адаптер

**Готово:** допит працює з Groq; перемикання на локальну Ollama лише через env; тести проходять без мережі.

### Етап 4. Фронтенд
- [x] Карта, повзунок часу, чат допиту, дошка доказів
- [x] Оновлення через Mercure (хаб у FrankenPHP, див. [ADR 0001](adr/0001-mercure-without-bundle.md))

**Готово:** справу можна пройти в браузері. Це кінець MVP.

### Етап 5. Гілки часу
- [x] Втручання, форк потоку, перерахунок симуляції (див. [ADR 0002](adr/0002-time-branches.md))
- [x] Порівняння двох гілок в UI

**Готово:** оригінальна гілка не змінюється, альтернативна відтворюється з тих самих подій.

### Етап 6. Спостереження
- [x] Trace ID через HTTP і RabbitMQ (див. [ADR 0003](adr/0003-observability.md))
- [x] Дашборди: латентність, черги, токени LLM

### Етап 7. Друга комірка
- [x] Маршрутизація справ між комірками: за токеном гравця замість таблиці `case_id → cell` (див. [ADR 0004](adr/0004-cells.md))
- [x] Другий стек, сценарій відмови (`.\dev.ps1 failover`)

**Готово:** зупинка `cell-a` не впливає на справи в `cell-b`.

## 7. Ризики

| Ризик | Що робимо |
|---|---|
| Інфраструктура з'їдає весь час | Traefik і спостереження мінімальні до MVP |
| Ліміти Groq | rate limiter, Fake для розробки, Ollama як запасний варіант |
| LLM вигадує факти | знання обмежені, `revealedFactIds` перевіряються |
| Зміна формату подій | версії в назвах, upcasters |

## Джерела

- [Groq: моделі](https://console.groq.com/docs/models), [ліміти](https://console.groq.com/docs/rate-limits), [structured outputs](https://console.groq.com/docs/structured-outputs), [OpenAI-сумісність](https://console.groq.com/docs/openai), [вимкнені моделі](https://console.groq.com/docs/deprecations)
- [Symfony releases](https://symfony.com/releases)
- [symfony/ai-generic-platform](https://packagist.org/packages/symfony/ai-generic-platform)
