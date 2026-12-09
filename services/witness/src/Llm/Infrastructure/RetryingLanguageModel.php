<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\CompletionResult;
use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\LanguageModelUnavailable;

/** Повторює виклик після збою, поважаючи заголовок retry-after. Довге очікування не терпимо. */
final readonly class RetryingLanguageModel implements LanguageModel
{
    /** @param (\Closure(int): void)|null $sleep пауза в секундах; у тестах підміняється */
    public function __construct(
        private LanguageModel $inner,
        private int $maxRetries = 2,
        private int $maxDelaySeconds = 5,
        private ?\Closure $sleep = null,
    ) {
    }

    public function complete(CompletionRequest $request): CompletionResult
    {
        for ($attempt = 0;; ++$attempt) {
            try {
                return $this->inner->complete($request);
            } catch (LanguageModelUnavailable $e) {
                $delay = $e->retryAfterSeconds ?? 2 ** $attempt;
                if ($attempt >= $this->maxRetries || $delay > $this->maxDelaySeconds) {
                    throw $e;
                }
                $this->sleep !== null ? ($this->sleep)($delay) : sleep($delay);
            }
        }
    }
}
