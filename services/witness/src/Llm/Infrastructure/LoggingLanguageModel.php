<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\CompletionResult;
use App\Llm\Domain\InvalidModelOutput;
use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\LanguageModelUnavailable;
use Psr\Log\LoggerInterface;

/** Лічильник токенів і час відповіді. Ключів і повних промптів у логах немає. */
final readonly class LoggingLanguageModel implements LanguageModel
{
    public function __construct(private LanguageModel $inner, private LoggerInterface $logger)
    {
    }

    public function complete(CompletionRequest $request): CompletionResult
    {
        $started = hrtime(true);
        try {
            $result = $this->inner->complete($request);
        } catch (LanguageModelUnavailable|InvalidModelOutput $e) {
            $this->logger->warning('LLM call failed: '.$e->getMessage(), ['tier' => $request->tier->value, 'error' => $e->getMessage()]);

            throw $e;
        }

        $this->logger->info('LLM call finished.', [
            'tier' => $request->tier->value,
            'model' => $result->model,
            'inputTokens' => $result->inputTokens,
            'outputTokens' => $result->outputTokens,
            'ms' => (int) ((hrtime(true) - $started) / 1_000_000),
        ]);

        return $result;
    }
}
