# Правила коду ChronoDetective

## Звідки взяті правила

| Репозиторій | Що взяли | Стан на 2026-12-08 |
|---|---|---|
| [jorge07/symfony-7-es-cqrs-boilerplate](https://github.com/jorge07/symfony-7-es-cqrs-boilerplate) | Event Sourcing, агрегати, проєкції | MIT, ~1.1k зірок, гілка `symfony-7`, останній коміт 08.2026 |
| [SorenMesselier-Sentis/template-ddd-symfony-api](https://github.com/SorenMesselier-Sentis/template-ddd-symfony-api) | структура, шини, контролери, Symfony 8 | Apache-2.0, 4 зірки |
| [alefsalu/orders-service](https://github.com/alefsalu/orders-service) | outbox, value objects, інструменти | MIT, 0 зірок, створений 11.2026 |
| [k2gl/pragmatic-franken](https://github.com/k2gl/pragmatic-franken) | FrankenPHP, сучасний PHP, обмеження на абстракції | MIT, 4 зірки |

Жоден не покриває весь наш стек, і в прочитаному немає cells чи LLM. Три з чотирьох маловідомі, тому це приклади, а не авторитет. Репозиторії прочитані вибірково, код не запускався. Переймаємо підходи, код не копіюємо.

## 1. Стиль PHP

- `declare(strict_types=1);` у кожному файлі.
- Класи `final` за замовчуванням.
- Команди, запити, події, value objects: `final readonly`.
- Залежності через constructor promotion.
- Entity та VO: приватний конструктор + іменовані (`create()`, `fromString()`).
- Аксесори без `get`: `id()`, `status()`.
- Фіксовані набори значень: `enum`.
- Винятки з іменованими конструкторами: `CaseNotFound::withId($id)`.

## 2. Шари

```
src/<Context>/
├── Domain/          агрегати, події, VO, порти
├── Application/
│   ├── Command/<UseCase>/   Command + Handler
│   └── Query/<UseCase>/     Query + Handler + View
├── Infrastructure/  DBAL, RabbitMQ, LLM
└── Ui/              Http, Cli
```

- `Domain` не залежить ні від чого: ні Symfony, ні Doctrine.
- `Application` залежить лише від `Domain`.
- `Infrastructure` і `Ui` не залежать один від одного.
- Контексти не імпортують код один одного, зв'язок через ID та події.
- Інтерфейс потрібен тільки на межі з зовнішнім світом (БД, брокер, LLM, файли). Інтерфейси "про запас" не створюємо.

## 3. CQRS і Messenger

- Три шини: `command.bus`, `query.bus`, `event.bus`.
- Одна команда = один handler з `__invoke()` і `#[AsMessageHandler(bus: '...')]`.
- `command.bus` виконує кожну команду в транзакції (`TransactionMiddleware` на DBAL; вбудований `doctrine_transaction` потребує ORM).
- Query нічого не змінює і повертає View/DTO, ніколи не агрегат.
- Для async-транспортів обов'язкові `retry_strategy` і `failure_transport`.

## 4. Event Sourcing

- Метод агрегата перевіряє правила й записує подію. Стан змінюється лише в `apply*()`.
- `apply*()` без перевірок і побічних ефектів.
- Назва події в минулому часі; тип зберігається з версією: `world.person_moved.v1`.
- Серіалізація явна (`toPayload()` / `fromPayload()`), ім'я класу в БД не пишемо.
- Записану подію не змінюємо. Новий формат = нова версія + upcaster.
- Секретів і персональних даних у подіях немає.
- Проєкцію можна повністю перебудувати з подій.
- Домен не читає годинник і не викликає `random_int()`: ігровий час є станом агрегата, випадковість дає `SeededRandom` (seed + ключ).

## 5. HTTP

- Один контролер = одна дія, `__invoke()`.
- Вхід через `#[MapRequestPayload]` з DTO і валідацією, без ручного `json_decode`.
- Контролер лише відправляє повідомлення в шину.
- Помилки у форматі `application/problem+json`.
- Префікс `/api/v1`, ключі JSON в одному стилі (`camelCase`).
- Перевіряємо, що ресурс належить поточному гравцю.

## 6. Тести

- Домен: unit-тести "дано події → команда → очікувані події", без моків і БД.
- Handlers та репозиторії: integration з реальним PostgreSQL.
- HTTP: функціональні тести основних сценаріїв.
- LLM: тільки `FakeLanguageModel` у CI.
- Атрибути PHPUnit, назви `test_cannot_accuse_closed_case`.

## 7. Помилки з референсів, які не повторюємо

| Що побачили | Наше правило |
|---|---|
| Deptrac дозволяє `Application → Infrastructure` | заборонено |
| Код імпортує те, що власний Deptrac забороняє | CI блокує merge |
| Повідомлення позначається опублікованим без підтвердження брокера | `published_at` лише після confirm |
| Немає брокера, а подія все одно "відправлена" | помилка, а не лог |
| Хеш пароля в event store | секрети не пишемо в події |
| Крок CI "перевірка покриття" тільки друкує текст | кожна перевірка реально падає |
| Приватні ключі та справжні секрети в репозиторії | у `.env*` в git лише значення для розробки, справжні секрети в `.env.local` |
| Порти БД відкриті назовні, образи `:latest` | `127.0.0.1`, зафіксовані версії |
| Контейнер від root | окремий користувач |
| README описує не те, що в коді | документацію оновлюємо в тому ж коміті |

## 8. Інструменти

Конфіги лежать у кожному сервісі, тут лише суть:

| Файл | Що вимагає |
|---|---|
| `phpstan.neon` | level 10, `src` і `tests`, без baseline |
| `.php-cs-fixer.dist.php` | `@Symfony`, `declare_strict_types`, `strict_param`, snake_case у назвах тестів |
| `deptrac.yaml` | правила шарів із розділу 2; з фреймворку в `Application` дозволені лише атрибути Messenger |
| `infra/check-arch-probe.sh` | створює навмисне порушення й перевіряє, що Deptrac його ловить |

Один набір команд: `composer ci` у сервісі, `.\dev.ps1 ci` для всіх.

## 9. Git

- Conventional Commits: `feat(world): add timeline fork`.
- Перед комітом `.\dev.ps1 ci`.
- Архітектурні рішення фіксуємо в `docs/adr/`.
- Коміти без рядка `Co-Authored-By`.
