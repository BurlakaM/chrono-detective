<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\CompletionResult;
use App\Llm\Domain\InvalidModelOutput;
use App\Llm\Domain\LanguageModel;
use JsonSchema\Validator;

/** Validates the answer against the request's JSON schema; one retry on failure. */
final readonly class ValidatingLanguageModel implements LanguageModel
{
    public function __construct(private LanguageModel $inner, private int $attempts = 2)
    {
    }

    public function complete(CompletionRequest $request): CompletionResult
    {
        if ($request->schema === null) {
            return $this->inner->complete($request);
        }

        $problem = null;
        for ($attempt = 1; $attempt <= $this->attempts; ++$attempt) {
            try {
                $result = $this->inner->complete($request);
            } catch (InvalidModelOutput $e) {
                if (!$e->retryable) {
                    throw $e;
                }
                $problem = $e->getMessage();
                continue;
            }
            $problem = $this->problemWith($result->content, $request->schema->definition);
            if ($problem === null) {
                return $result;
            }
        }

        throw InvalidModelOutput::because($problem ?? 'unknown');
    }

    /** @param array<string, mixed> $schema */
    private function problemWith(string $content, array $schema): ?string
    {
        try {
            $data = json_decode($content, false, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return 'not valid JSON: '.$e->getMessage();
        }

        $validator = new Validator();
        $validator->validate($data, json_decode(json_encode($schema, \JSON_THROW_ON_ERROR), false, 32, \JSON_THROW_ON_ERROR));

        if ($validator->isValid()) {
            return null;
        }
        $first = $validator->getErrors()[0] ?? null;
        $property = is_array($first) && is_string($first['property'] ?? null) ? $first['property'] : '?';
        $message = is_array($first) && is_string($first['message'] ?? null) ? $first['message'] : '?';

        return \sprintf('schema violation at "%s": %s', $property, $message);
    }
}
