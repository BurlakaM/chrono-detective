<?php

declare(strict_types=1);

namespace App\Tests\Unit\Llm;

use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\CompletionResult;
use App\Llm\Domain\InvalidModelOutput;
use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\LanguageModelUnavailable;
use App\Llm\Domain\UsageMeter;
use App\Llm\Infrastructure\FakeLanguageModel;
use App\Llm\Infrastructure\LoggingLanguageModel;
use App\Llm\Infrastructure\MeteredLanguageModel;
use App\Llm\Infrastructure\RateLimitedLanguageModel;
use App\Llm\Infrastructure\RetryingLanguageModel;
use App\Llm\Infrastructure\ValidatingLanguageModel;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class DecoratorsTest extends TestCase
{
    use LanguageModelContract;

    protected function model(): LanguageModel
    {
        return new ValidatingLanguageModel(new RetryingLanguageModel(new FakeLanguageModel(), sleep: static function (int $s): void {}));
    }

    public function test_retry_waits_for_retry_after_and_then_succeeds(): void
    {
        $slept = [];
        $calls = 0;
        $flaky = $this->scripted(static function () use (&$calls): string {
            if (++$calls < 3) {
                throw LanguageModelUnavailable::rateLimited(2);
            }

            return 'ok';
        });

        $result = (new RetryingLanguageModel($flaky, sleep: static function (int $s) use (&$slept): void {
            $slept[] = $s;
        }))->complete($this->request(null));

        self::assertSame('ok', $result->content);
        self::assertSame([2, 2], $slept);
    }

    public function test_retry_gives_up_after_the_limit_and_on_long_waits(): void
    {
        $calls = 0;
        $down = $this->scripted(static function () use (&$calls): never {
            ++$calls;

            throw LanguageModelUnavailable::because('down');
        });
        $retrying = new RetryingLanguageModel($down, maxRetries: 2, sleep: static function (int $s): void {});

        try {
            $retrying->complete($this->request(null));
            self::fail('Expected a failure.');
        } catch (LanguageModelUnavailable) {
            self::assertSame(3, $calls);
        }

        $this->expectException(LanguageModelUnavailable::class);
        (new RetryingLanguageModel($this->scripted(static fn (): never => throw LanguageModelUnavailable::rateLimited(60)), sleep: static function (int $s): void {
            self::fail('Must not wait a minute.');
        }))->complete($this->request(null));
    }

    public function test_validation_retries_once_and_then_fails(): void
    {
        $calls = 0;
        $broken = $this->scripted(static function () use (&$calls): string {
            ++$calls;

            return '{"reply":"hi"}';
        });

        try {
            (new ValidatingLanguageModel($broken))->complete($this->request(self::schema()));
            self::fail('Expected invalid output.');
        } catch (InvalidModelOutput $e) {
            self::assertSame(2, $calls);
            self::assertStringContainsString('schema violation', $e->getMessage());
        }
    }

    public function test_validation_retries_when_the_provider_fails_to_generate(): void
    {
        $calls = 0;
        $model = $this->scripted(static function () use (&$calls): string {
            if (++$calls === 1) {
                throw InvalidModelOutput::generationFailed('HTTP 400 json_validate_failed.');
            }

            return '{"reply":"ok","mood":"calm","revealedFactIds":[]}';
        });

        $result = (new ValidatingLanguageModel($model))->complete($this->request(self::schema()));

        self::assertStringContainsString('"reply":"ok"', $result->content);
        self::assertSame(2, $calls);
    }

    public function test_validation_accepts_the_second_attempt(): void
    {
        $calls = 0;
        $model = $this->scripted(static function () use (&$calls): string {
            return ++$calls === 1 ? 'not json' : '{"reply":"hi","mood":"calm","revealedFactIds":[]}';
        });

        $result = (new ValidatingLanguageModel($model))->complete($this->request(self::schema()));

        self::assertSame(2, $calls);
        self::assertStringContainsString('"calm"', $result->content);
    }

    public function test_rate_limiter_rejects_when_the_wait_is_too_long(): void
    {
        $factory = new RateLimiterFactory(['id' => 'llm', 'policy' => 'fixed_window', 'limit' => 1, 'interval' => '1 hour'], new InMemoryStorage());
        $model = new RateLimitedLanguageModel(new FakeLanguageModel(), $factory->create(), 1);

        $model->complete($this->request(null));

        $this->expectException(LanguageModelUnavailable::class);
        $model->complete($this->request(null));
    }

    public function test_log_has_token_counts_and_no_prompt(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<string> */
            public array $lines = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->lines[] = $message.' '.json_encode($context, \JSON_UNESCAPED_UNICODE);
            }
        };

        (new LoggingLanguageModel(new FakeLanguageModel(), $logger))->complete($this->request(null));

        self::assertCount(1, $logger->lines);
        self::assertStringContainsString('inputTokens', $logger->lines[0]);
        self::assertStringNotContainsString('Whom did you see', $logger->lines[0]);
    }

    public function test_metered_model_counts_successes_and_failures_and_still_throws(): void
    {
        $meter = new class implements UsageMeter {
            /** @var list<array{string, string, bool, int, int}> */
            public array $calls = [];

            public function record(string $tier, string $model, bool $succeeded, int $inputTokens, int $outputTokens, int $milliseconds): void
            {
                $this->calls[] = [$tier, $model, $succeeded, $inputTokens, $outputTokens];
            }

            /** @return list<\App\Llm\Domain\UsageRow> */
            public function snapshot(): array
            {
                return [];
            }
        };

        (new MeteredLanguageModel(new FakeLanguageModel(), $meter))->complete($this->request(null));
        $failing = new class implements LanguageModel {
            public function complete(CompletionRequest $request): CompletionResult
            {
                throw LanguageModelUnavailable::rateLimited(1);
            }
        };
        try {
            (new MeteredLanguageModel($failing, $meter))->complete($this->request(null));
            self::fail('The failure was swallowed.');
        } catch (LanguageModelUnavailable) {
        }

        self::assertCount(2, $meter->calls);
        self::assertSame(['fake', true], [$meter->calls[0][1], $meter->calls[0][2]]);
        self::assertSame('unknown', $meter->calls[1][1]);
        self::assertFalse($meter->calls[1][2]);
    }

    /** @param \Closure(): string $content */
    private function scripted(\Closure $content): LanguageModel
    {
        return new class($content) implements LanguageModel {
            /** @param \Closure(): string $content */
            public function __construct(private readonly \Closure $content)
            {
            }

            public function complete(CompletionRequest $request): CompletionResult
            {
                return new CompletionResult(($this->content)(), 'scripted', 1, 1);
            }
        };
    }
}
