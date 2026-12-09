<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\UsageMeter;
use Psr\Log\LoggerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Єдине місце, де назви провайдерів стають об'єктами. Новий провайдер = нова гілка тут. */
final readonly class LanguageModelFactory
{
    public function __construct(
        private HttpClientInterface $http,
        private LoggerInterface $logger,
        private UsageMeter $usage,
        private RateLimiterFactory $limiter,
        private string $provider,
        private string $baseUrl,
        private string $apiKey,
        private string $fastModel,
        private string $smartModel,
        private string $structuredOutput,
        private string $reasoningEffort,
    ) {
    }

    public function create(): LanguageModel
    {
        if ($this->provider === 'fake') {
            return new MeteredLanguageModel(new FakeLanguageModel(), $this->usage);
        }

        $model = match ($this->provider) {
            'openai_compatible' => new OpenAiCompatibleModel(
                $this->http,
                $this->baseUrl,
                $this->apiKey,
                $this->fastModel,
                $this->smartModel,
                $this->structuredOutput,
                $this->reasoningEffort,
            ),
            default => throw new \InvalidArgumentException(\sprintf('Unknown LLM_PROVIDER "%s".', $this->provider)),
        };

        // Зовнішній шар виконується першим: лічильник і лог бачать підсумок, ліміт стоїть перед кожною спробою.
        return new MeteredLanguageModel(
            new LoggingLanguageModel(
                new ValidatingLanguageModel(
                    new RetryingLanguageModel(
                        new RateLimitedLanguageModel($model, $this->limiter->create('llm')),
                    ),
                ),
                $this->logger,
            ),
            $this->usage,
        );
    }
}
