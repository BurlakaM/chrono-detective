<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\CompletionResult;
use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\UsageMeter;

/** Зовнішній шар: рахує кожен підсумковий виклик (разом із повторами всередині), успішний чи ні. */
final readonly class MeteredLanguageModel implements LanguageModel
{
    public function __construct(private LanguageModel $inner, private UsageMeter $meter)
    {
    }

    public function complete(CompletionRequest $request): CompletionResult
    {
        $started = hrtime(true);
        try {
            $result = $this->inner->complete($request);
        } catch (\Throwable $e) {
            $this->meter->record($request->tier->value, 'unknown', false, 0, 0, $this->elapsed($started));

            throw $e;
        }

        $this->meter->record($request->tier->value, $result->model, true, $result->inputTokens, $result->outputTokens, $this->elapsed($started));

        return $result;
    }

    private function elapsed(int $started): int
    {
        return (int) ((hrtime(true) - $started) / 1_000_000);
    }
}
