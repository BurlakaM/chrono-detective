# ChronoDetective: implementation plan

As of 2026-12-10. Coding rules: [CODING_RULES.md](CODING_RULES.md).

## 1. What we are building

A detective game with a time machine. Characters live in a small town, and a crime happens. The player rewinds time, collects evidence, questions witnesses and names the culprit. They can intervene in the past and get an alternative branch of events.

**Game language:** English (interface, scenario, witness answers): this avoids the gender and case errors the model made in Ukrainian.

**The main rule of the game:** the simulation decides what is true, not the LLM. The model only voices what a character knows.

**MVP:** one case, 5 characters, 6 locations, one day of game time, witness interrogation, accusation. No time branches (they come in stage 5).

## 2. Stack

| What | Choice |
|---|---|
| Language, framework | PHP 8.4, Symfony 8.2 |
| Server | FrankenPHP (with built-in Mercure) |
| Data | PostgreSQL (events, outbox, projections) |
| Queues | RabbitMQ + Symfony Messenger |
| Cache, rate limit | Redis |
| Gateway | Traefik |
| LLM | Groq through our own abstraction |
| Frontend | Vue 3 + TypeScript |
| Quality | PHPStan 2, PHP-CS-Fixer, Deptrac, PHPUnit |
| Observability | our own trace id (W3C `traceparent`), Prometheus + Grafana ([ADR 0003](adr/0003-observability.md)) |
| Runtime | Docker Compose: two cells and a shared gateway |

- The local PHP in OSPanel is 8.2, while Symfony 8.2 requires 8.4. So everything runs in Docker and OSPanel is not needed.
- Symfony 8.2 is supported until July 2027. After that, upgrade to 8.3 and 8.4 LTS.
- API Platform and gRPC are not in the MVP: the API is small, and plain controllers show CQRS better.

## 3. Architecture

### 3.1 Services

| Service | Responsible for | Data model |
|---|---|---|
| `world` | simulation, event store, time branches | Event Sourcing |
| `witness` | character memory, interrogation, LLM | ordinary tables + answer events |
| `game` | players, cases, evidence, accusations, API for the frontend | CQRS projections |

Each service has its own database (at first separate databases in one PostgreSQL). Services do not read each other's tables.

```
Vue ──> Traefik ──> game ──HTTP──> witness ──> LLM (Groq)
                     ^                ^
                     └── RabbitMQ ────┘
                             ^
                           world (event store + outbox)
```

Interrogation and the accusation check are synchronous HTTP calls, because the player waits for the answer. Everything else travels as events.

### 3.2 Cells

A **cell** is a full copy of the stack (3 services, databases, queues) that serves many cases. A separate copy per case would cost too much.

- From day one every message carries `cell_id` and `case_id`.
- Stages 0–6 work with one cell.
- Stage 7 starts a second one (`docker compose -p cell-b`); the gateway routes by the player's token (see [ADR 0004](adr/0004-cells.md)).

### 3.3 Event store

Our own thin implementation on DBAL (for learning; a ready-made alternative: `patchlevel/event-sourcing`).

```
events(global_position, stream_id, version, event_type, payload jsonb,
       metadata jsonb, occurred_at, UNIQUE(stream_id, version))
outbox(id, event_type, payload, created_at, published_at, attempts)
inbox(message_id PRIMARY KEY, processed_at)   -- on consumers
```

- `UNIQUE(stream_id, version)` gives optimistic locking.
- The event and the outbox record are written in one transaction.
- One relay process per service waits for the publisher confirm and only then sets `published_at`.
- Consumers are idempotent thanks to `inbox`.

### 3.4 Determinism and time branches

- The domain has no `new DateTimeImmutable()` and no `random_int()`. Game time is aggregate state.
- `SeededRandom` is stateless: a choice depends only on the seed and a key (character, time), so meddling with one character's fate does not shift the others' choices.
- The `CaseStarted` event holds the whole scenario and the solution. `world` exposes only filtered integration events.
- A branch = a new stream with `parent_branch_id` and `fork_version`: read the parent events up to the fork, then its own.
- **LLM answers are stored as events.** Replay never calls the model again.

## 4. LLM abstraction

### 4.1 Two levels

```
Application:    WitnessVoice          "answer the question knowing only X"
                     │
Infrastructure: LlmWitnessVoice       builds the prompt, checks the answer
                     │
                LanguageModel         "generate an answer"
                     ├── OpenAiCompatibleModel   Groq, OpenAI, OpenRouter, Ollama
                     ├── AnthropicModel          (later, another protocol)
                     └── FakeLanguageModel       tests, no network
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
        public ModelTier $tier,          // Fast | Smart, not a model name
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

Model and provider names exist only in configuration and adapters.

### 4.2 Switching

```dotenv
LLM_PROVIDER=openai_compatible
LLM_BASE_URL=https://api.groq.com/openai/v1
LLM_API_KEY=            # only in .env.local, not in git
LLM_MODEL_FAST=openai/gpt-oss-20b
LLM_MODEL_SMART=openai/gpt-oss-120b
LLM_STRUCTURED_OUTPUT=strict    # strict | json_object
```

- Another OpenAI-compatible service: change env only.
- Another protocol: a new adapter and one line in the factory. The domain does not change.

The adapter is written on `symfony/http-client`. Symfony AI has a generic bridge, but it is currently at 1.0.0-BETA1. It can be added later as another adapter.

### 4.3 Decorators around `LanguageModel`

1. Logging and token counter (no keys or full prompts in prod).
2. Rate limiter (Redis), to avoid hitting 429.
3. Retry that honours the `retry-after` header.
4. Validation of the answer against the JSON schema, one retry.
5. Fallback to a second provider, or if there is none, the template answer "I don't want to talk right now".

### 4.4 Protection against leaking the solution

- Only what the character knows goes into the prompt. The full truth is not there.
- The culprit gets their alibi, not a description of the crime, so there is nothing for a clever question to make them "confess".
- Every witness remembers where they were and what they did at the moment of the crime. The culprit's alibi has the same shape: if only the culprit had such a memory, they would give themselves away on the first question. The activities are set in `evening` in the scenario.
- The player's question is passed only as a user message, never inserted into the system prompt.
- The answer follows the schema `{ "reply": string, "mood": string, "revealedFactIds": string[] }`. Evidence is revealed only for IDs that really are in the character's knowledge.

### 4.5 Groq specifics

- The `gpt-oss-20b` and `gpt-oss-120b` models support strict JSON Schema. All fields must be in `required`, and every object must have `additionalProperties: false`.
- Structured outputs have no streaming, so we show "the witness is thinking…".
- Do not send `logprobs`, `logit_bias`, `top_logprobs`, `messages[].name`; `n` must be 1.
- Llama 3.x was turned off on the free and developer tiers in August 2026.
- Documented limits: 30 requests/min, 1,000/day, 8,000 tokens/min, 200,000 tokens/day. The page is ambiguous about the tier.
- **Check in the Groq console:** a third-party blog says free limits drop from 14 December 2026 (10/min, 100/day). The official pages I read do not say so.
- Budget: one interrogation up to 1,500 tokens, the dialogue history is trimmed.
- Ukrainian in `gpt-oss-20b` proved unreliable (gender, cases), so witnesses answer in English.
- `400` with `json_validate_failed`, `output_parse_failed` or `tool_use_failed` means the model spoiled its answer: such a call is retried once.
- Past answers are sent back to the model in the JSON shape of the schema, and template refusals are left out of the history.

## 5. Repository structure

```
symphony/
├── services/
│   ├── world/    src/{Simulation,Shared}, scenarios/
│   ├── witness/  src/{Interrogation,Llm,Shared}
│   └── game/     src/{Investigation,Player,Shared}
├── contracts/    examples of integration messages
├── web/          Vue
├── infra/
│   ├── cells/        env file of each cell
│   ├── docker/       PHP image, Caddyfile for game
│   ├── traefik/      routes between cells
│   ├── prometheus/   metric targets
│   ├── grafana/      dashboard and data source
│   ├── postgres/     database creation
│   └── *.ps1, *.sh   smoke, failover, layer check
├── docs/             plan, rules, adr/
├── compose.yaml      one cell: services, workers, databases, broker, cache
├── compose.edge.yaml shared: Traefik, web, Prometheus, Grafana
└── dev.ps1           development commands (no make needed on Windows)
```

There is no shared PHP code between services apart from technical details. The domain is never shared: services agree through `contracts/`. Technical code (messaging, tracing) is copied into each service that needs it.

## 6. Stages

### Stage 0. Skeleton
- [x] `git init`, `.gitignore`, `CLAUDE.md` pointing to the rules
- [x] Compose: PostgreSQL, RabbitMQ, Redis, Traefik
- [x] Service template: Symfony 8.2 + FrankenPHP, `/health`
- [x] PHPStan, CS-Fixer, Deptrac, PHPUnit, `dev.ps1 ci`, GitHub Actions workflow (not yet run on GitHub)

**Done when:** `.\dev.ps1 up` starts everything, `.\dev.ps1 ci` is green, a deliberate layer violation breaks the check.

### Stage 1. The world
- [x] `CaseWorld` aggregate: start, tick, movement, action, crime
- [x] Event store on DBAL, version conflict
- [x] `GameTime`, `SeededRandom` (instead of `GameClock` and `RandomSource` ports)
- [x] One case scenario in YAML (`clockmaker`, the culprit depends on the seed)

**Done when:** the same seed gives the same sequence of events (test).

### Stage 2. Events and the game
- [x] Outbox, relay, inbox, retry, dead letter
- [x] Projections in `game`: case file, observations, evidence
- [x] Deptrac in `game`: `deptrac.contexts.yaml`, the `Investigation` and `Player` contexts do not import each other
- [x] API: player, start a case, inspect a location at a chosen hour, accuse
- [x] Projection rebuild command (`chrono:projections:rebuild`)

**Done when:** a case can be played over HTTP; redelivery does not duplicate data.

Stage 2 decisions:

- `world` lives through the whole day at once and sends one `world.case_recorded.v1` message. The player "rewinds time" by choosing the hour to inspect.
- The record has no solution, and the crime scene is not observed from the moment of the crime.
- The player has 15 inspections and one accusation.
- The accusation is checked by a synchronous HTTP call `game → world` (the second place with HTTP, besides interrogation): only `world` knows the truth.
- `contracts/` holds example messages instead of JSON schemas; tests on both sides check them.

### Stage 3. Witnesses and the LLM
- [x] Language check on Groq models (`gpt-oss-20b`, 2026-12-10): in Ukrainian the model confused genders and cases and skipped facts, so the game was translated into English
- [x] `LanguageModel`, `OpenAiCompatibleModel`, `FakeLanguageModel`
- [x] Decorators from 4.3 (logging, rate limiter, retry, schema check; a template answer instead of a second provider)
- [x] Character knowledge from world events, interrogation, the culprit's lie
- [x] Contract tests that every adapter passes

**Done when:** interrogation works with Groq; switching to a local Ollama takes env only; tests pass without a network.

### Stage 4. Frontend
- [x] Map, time slider, interrogation chat, evidence board
- [x] Updates through Mercure (hub inside FrankenPHP, see [ADR 0001](adr/0001-mercure-without-bundle.md))

**Done when:** a case can be played in the browser. This is the end of the MVP.

### Stage 5. Time branches
- [x] Intervention, stream fork, recalculating the simulation (see [ADR 0002](adr/0002-time-branches.md))
- [x] Comparison of two branches in the UI

**Done when:** the original timeline does not change, the alternative one is reproduced from the same events.

### Stage 6. Observability
- [x] Trace ID through HTTP and RabbitMQ (see [ADR 0003](adr/0003-observability.md))
- [x] Dashboards: latency, queues, LLM tokens

### Stage 7. Second cell
- [x] Routing cases between cells: by the player's token instead of a `case_id → cell` table (see [ADR 0004](adr/0004-cells.md))
- [x] Second stack, failure scenario (`.\dev.ps1 failover`)

**Done when:** stopping `cell-a` does not affect cases in `cell-b`.

## 7. Risks

| Risk | What we do |
|---|---|
| Infrastructure eats all the time | Traefik and observability stay minimal until the MVP |
| Groq limits | rate limiter, Fake for development, Ollama as a fallback |
| The LLM makes facts up | knowledge is limited, `revealedFactIds` are checked |
| Event format changes | versions in names, upcasters |

## Sources

- [Groq: models](https://console.groq.com/docs/models), [limits](https://console.groq.com/docs/rate-limits), [structured outputs](https://console.groq.com/docs/structured-outputs), [OpenAI compatibility](https://console.groq.com/docs/openai), [deprecated models](https://console.groq.com/docs/deprecations)
- [Symfony releases](https://symfony.com/releases)
- [symfony/ai-generic-platform](https://packagist.org/packages/symfony/ai-generic-platform)
