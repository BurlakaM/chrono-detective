<?php

declare(strict_types=1);

namespace App\Llm\Domain;

interface LanguageModel
{
    /** @throws LanguageModelUnavailable|InvalidModelOutput */
    public function complete(CompletionRequest $request): CompletionResult;
}
