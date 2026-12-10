<?php

declare(strict_types=1);

namespace App\Tests\Unit\Llm;

use App\Llm\Domain\ChatMessage;
use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\JsonSchema;
use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\ModelTier;

/** The contract every `LanguageModel` adapter passes: new providers add their own subclass. */
trait LanguageModelContract
{
    abstract protected function model(): LanguageModel;

    public function test_it_answers_a_plain_request(): void
    {
        $result = $this->model()->complete($this->request(null));

        self::assertNotSame('', $result->content);
        self::assertNotSame('', $result->model);
        self::assertGreaterThanOrEqual(0, $result->inputTokens);
        self::assertGreaterThanOrEqual(0, $result->outputTokens);
    }

    public function test_it_answers_in_the_requested_schema(): void
    {
        $result = $this->model()->complete($this->request(self::schema()));

        $data = json_decode($result->content, true, 8, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertIsString($data['reply'] ?? null);
        self::assertIsArray($data['revealedFactIds'] ?? null);
    }

    protected function request(?JsonSchema $schema): CompletionRequest
    {
        return new CompletionRequest(
            ModelTier::Fast,
            "You are a witness.\n[olena-1] 19:00, in the library you saw Taras.",
            [ChatMessage::user('Whom did you see in the library?')],
            $schema,
            300,
        );
    }

    protected static function schema(): JsonSchema
    {
        return new JsonSchema('reply', [
            'type' => 'object',
            'properties' => [
                'reply' => ['type' => 'string'],
                'mood' => ['type' => 'string'],
                'revealedFactIds' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
            'required' => ['reply', 'mood', 'revealedFactIds'],
            'additionalProperties' => false,
        ]);
    }
}
