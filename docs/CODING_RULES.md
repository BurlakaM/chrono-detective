# ChronoDetective coding rules

## Where the rules come from

| Repository | What we took | As of 2026-12-08 |
|---|---|---|
| [jorge07/symfony-7-es-cqrs-boilerplate](https://github.com/jorge07/symfony-7-es-cqrs-boilerplate) | Event Sourcing, aggregates, projections | MIT, ~1.1k stars, branch `symfony-7`, last commit 08.2026 |
| [SorenMesselier-Sentis/template-ddd-symfony-api](https://github.com/SorenMesselier-Sentis/template-ddd-symfony-api) | structure, buses, controllers, Symfony 8 | Apache-2.0, 4 stars |
| [alefsalu/orders-service](https://github.com/alefsalu/orders-service) | outbox, value objects, tooling | MIT, 0 stars, created 11.2026 |
| [k2gl/pragmatic-franken](https://github.com/k2gl/pragmatic-franken) | FrankenPHP, modern PHP, limits on abstractions | MIT, 4 stars |

None of them covers our whole stack, and nothing we read there has cells or an LLM. Three of the four are little known, so they are examples, not an authority. The repositories were read selectively and their code was not run. We adopt approaches and do not copy code.

## 1. PHP style

- `declare(strict_types=1);` in every file.
- Classes are `final` by default.
- Commands, queries, events, value objects: `final readonly`.
- Dependencies through constructor promotion.
- Entities and VOs: private constructor plus named ones (`create()`, `fromString()`).
- Accessors without `get`: `id()`, `status()`.
- Fixed sets of values: `enum`.
- Exceptions with named constructors: `CaseNotFound::withId($id)`.

## 2. Layers

```
src/<Context>/
├── Domain/          aggregates, events, VOs, ports
├── Application/
│   ├── Command/<UseCase>/   Command + Handler
│   └── Query/<UseCase>/     Query + Handler + View
├── Infrastructure/  DBAL, RabbitMQ, LLM
└── Ui/              Http, Cli
```

- `Domain` depends on nothing: neither Symfony nor Doctrine.
- `Application` depends on `Domain` only.
- `Infrastructure` and `Ui` do not depend on each other.
- Contexts do not import each other's code; they are linked through IDs and events.
- An interface is needed only at the boundary with the outside world (database, broker, LLM, files). No interfaces "just in case".

## 3. CQRS and Messenger

- Three buses: `command.bus`, `query.bus`, `event.bus`.
- One command = one handler with `__invoke()` and `#[AsMessageHandler(bus: '...')]`.
- `command.bus` runs every command in a transaction (`TransactionMiddleware` on DBAL; the built-in `doctrine_transaction` needs the ORM).
- A query changes nothing and returns a View/DTO, never an aggregate.
- Async transports must have `retry_strategy` and `failure_transport`.

## 4. Event Sourcing

- An aggregate method checks the rules and records an event. State changes only in `apply*()`.
- `apply*()` has no checks and no side effects.
- Event names are in the past tense; the type is stored with a version: `world.person_moved.v1`.
- Serialisation is explicit (`toPayload()` / `fromPayload()`), class names are not written to the database.
- A recorded event is never changed. A new format = a new version + an upcaster.
- Events hold no secrets and no personal data.
- A projection can be fully rebuilt from events.
- The domain does not read the clock or call `random_int()`: game time is aggregate state, randomness comes from `SeededRandom` (seed + key).

## 5. HTTP

- One controller = one action, `__invoke()`.
- Input through `#[MapRequestPayload]` with a DTO and validation, no manual `json_decode`.
- A controller only dispatches a message to a bus.
- Errors in the `application/problem+json` format.
- `/api/v1` prefix, JSON keys in one style (`camelCase`).
- Check that the resource belongs to the current player.

## 6. Tests

- Domain: unit tests "given events → command → expected events", without mocks or a database.
- Handlers and repositories: integration tests with a real PostgreSQL.
- HTTP: functional tests of the main scenarios.
- LLM: only `FakeLanguageModel` in CI.
- PHPUnit attributes, names like `test_cannot_accuse_closed_case`.

## 7. Mistakes seen in the references that we do not repeat

| What we saw | Our rule |
|---|---|
| Deptrac allows `Application → Infrastructure` | forbidden |
| Code imports what its own Deptrac forbids | CI blocks the merge |
| A message is marked as published without broker confirmation | `published_at` only after confirm |
| There is no broker, yet the event is "sent" anyway | an error, not a log line |
| A password hash in the event store | no secrets in events |
| A "coverage check" CI step only prints text | every check really fails |
| Private keys and real secrets in the repository | `.env*` files in git hold development values only, real secrets go to `.env.local` |
| Database ports open to the outside, `:latest` images | `127.0.0.1`, pinned versions |
| Container running as root | a separate user |
| README describes something other than the code | documentation is updated in the same commit |

## 8. Tools

The configs live in each service, here is only the gist:

| File | What it requires |
|---|---|
| `phpstan.neon` | level 10, `src` and `tests`, no baseline |
| `.php-cs-fixer.dist.php` | `@Symfony`, `declare_strict_types`, `strict_param`, snake_case test names |
| `deptrac.yaml` | the layer rules from section 2; of the framework only Messenger attributes are allowed in `Application` |
| `infra/check-arch-probe.sh` | creates a deliberate violation and checks that Deptrac catches it |

One set of commands: `composer ci` inside a service, `.\dev.ps1 ci` for everything.

## 9. Git

- Conventional Commits: `feat(world): add timeline fork`.
- `.\dev.ps1 ci` before a commit.
- Architecture decisions are recorded in `docs/adr/`.
- Commits carry no `Co-Authored-By` line.

## 10. Language

- Code comments, test data, scripts and documentation are written in English.
