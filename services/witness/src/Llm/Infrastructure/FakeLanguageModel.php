<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\CompletionResult;
use App\Llm\Domain\LanguageModel;

/**
 * A model without network access for development and tests. It finds fact lines of the form
 * "[id] text" in the system prompt and tells those whose words appear in the last question.
 */
final class FakeLanguageModel implements LanguageModel
{
    /** @var list<CompletionRequest> */
    public array $requests = [];

    /** @param (\Closure(CompletionRequest): string)|null $responder replaces the answer in tests */
    public function __construct(private readonly ?\Closure $responder = null)
    {
    }

    public function complete(CompletionRequest $request): CompletionResult
    {
        $this->requests[] = $request;
        $content = $this->responder !== null ? ($this->responder)($request) : $this->defaultAnswer($request);

        return new CompletionResult($content, 'fake', (int) (mb_strlen($request->systemPrompt) / 4), (int) (mb_strlen($content) / 4));
    }

    private function defaultAnswer(CompletionRequest $request): string
    {
        $question = mb_strtolower(array_last($request->messages)->content ?? '');
        $words = array_filter(
            preg_split('/[^\p{L}]+/u', $question) ?: [],
            static fn (string $word): bool => mb_strlen($word) >= 5,
        );

        $ids = [];
        $texts = [];
        preg_match_all('/^\[([^\]]+)\] (.+)$/mu', $request->systemPrompt, $matches, \PREG_SET_ORDER);
        foreach ($matches as [, $id, $text]) {
            foreach ($words as $word) {
                if (str_contains(mb_strtolower($text), mb_substr($word, 0, 5))) {
                    $ids[] = $id;
                    $texts[] = $text;
                    break;
                }
            }
        }

        if ($request->schema === null) {
            return 'I have nothing to add.';
        }

        return json_encode([
            'reply' => $texts === [] ? 'I don\'t know anything about that.' : 'I remember this: '.implode(' ', $texts),
            'mood' => 'neutral',
            'revealedFactIds' => $ids,
        ], \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
    }
}
