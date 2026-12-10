<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\CompletionResult;
use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\LanguageModelUnavailable;
use Symfony\Component\RateLimiter\Exception\MaxWaitDurationExceededException;
use Symfony\Component\RateLimiter\LimiterInterface;

/** Our own request limit (Redis), to stay clear of the provider's 429. A short queue is waited out. */
final readonly class RateLimitedLanguageModel implements LanguageModel
{
    public function __construct(private LanguageModel $inner, private LimiterInterface $limiter, private int $maxWaitSeconds = 5)
    {
    }

    public function complete(CompletionRequest $request): CompletionResult
    {
        try {
            $this->limiter->reserve(1, $this->maxWaitSeconds)->wait();
        } catch (MaxWaitDurationExceededException) {
            throw LanguageModelUnavailable::rateLimited($this->maxWaitSeconds);
        }

        return $this->inner->complete($request);
    }
}
