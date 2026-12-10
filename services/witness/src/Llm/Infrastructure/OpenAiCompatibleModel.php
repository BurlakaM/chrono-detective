<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\CompletionRequest;
use App\Llm\Domain\CompletionResult;
use App\Llm\Domain\InvalidModelOutput;
use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\LanguageModelUnavailable;
use App\Llm\Domain\ModelTier;
use App\Shared\Domain\InvalidPayload;
use App\Shared\Domain\Payload;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Groq, OpenAI, OpenRouter, Ollama: anything that speaks the /chat/completions protocol. */
final readonly class OpenAiCompatibleModel implements LanguageModel
{
    public const string STRICT = 'strict';
    public const string JSON_OBJECT = 'json_object';

    /** Codes by which Groq reports that the model spoiled its own answer: the request is fine, so retry. */
    private const array GENERATION_FAILURES = ['json_validate_failed', 'output_parse_failed', 'tool_use_failed'];

    public function __construct(
        private HttpClientInterface $http,
        private string $baseUrl,
        private string $apiKey,
        private string $fastModel,
        private string $smartModel,
        private string $structuredOutput = self::STRICT,
        private string $reasoningEffort = '',
    ) {
    }

    public function complete(CompletionRequest $request): CompletionResult
    {
        try {
            $response = $this->http->request('POST', rtrim($this->baseUrl, '/').'/chat/completions', [
                'headers' => $this->apiKey === '' ? [] : ['Authorization' => 'Bearer '.$this->apiKey],
                'json' => $this->body($request),
                'timeout' => 30,
            ]);
            $status = $response->getStatusCode();
            $headers = $response->getHeaders(false);
            $raw = $response->getContent(false);
        } catch (TransportExceptionInterface $e) {
            throw LanguageModelUnavailable::because($e->getMessage());
        }

        if ($status === 429) {
            $after = $headers['retry-after'][0] ?? null;
            throw LanguageModelUnavailable::rateLimited(\is_string($after) && is_numeric($after) ? (int) ceil((float) $after) : null);
        }
        if ($status >= 500) {
            throw LanguageModelUnavailable::because(\sprintf('the provider answered with HTTP %d.', $status));
        }
        $code = $this->errorCode($raw);
        if ($status === 400 && \in_array($code, self::GENERATION_FAILURES, true)) {
            throw InvalidModelOutput::generationFailed(\sprintf('HTTP 400 %s.', $code));
        }
        if ($status >= 400) {
            // The key, model or parameters are misconfigured: retrying will not help.
            throw InvalidModelOutput::because(\sprintf('the provider rejected the request with HTTP %d (%s).', $status, $this->errorCode($raw) ?? 'no code'));
        }

        return $this->parse($raw);
    }

    /** Only the short error code: the rest of the body may hold generated text, which does not belong in logs. */
    private function errorCode(string $raw): ?string
    {
        $data = json_decode($raw, true);
        $code = \is_array($data) && \is_array($data['error'] ?? null) ? ($data['error']['code'] ?? null) : null;

        return \is_string($code) ? $code : null;
    }

    /** @return array<string, mixed> */
    private function body(CompletionRequest $request): array
    {
        $system = $request->systemPrompt;
        $body = [
            'model' => $request->tier === ModelTier::Smart ? $this->smartModel : $this->fastModel,
            'max_completion_tokens' => $request->maxOutputTokens,
        ];
        if ($this->reasoningEffort !== '') {
            $body['reasoning_effort'] = $this->reasoningEffort;
        }

        if ($request->schema !== null) {
            if ($this->structuredOutput === self::STRICT) {
                $body['response_format'] = [
                    'type' => 'json_schema',
                    'json_schema' => ['name' => $request->schema->name, 'strict' => true, 'schema' => $request->schema->definition],
                ];
            } else {
                $body['response_format'] = ['type' => 'json_object'];
                $system .= "\n\nAnswer with a JSON object only, following this schema: ".json_encode($request->schema->definition, \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
            }
        }

        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($request->messages as $message) {
            $messages[] = ['role' => $message->role->value, 'content' => $message->content];
        }
        $body['messages'] = $messages;

        return $body;
    }

    private function parse(string $raw): CompletionResult
    {
        try {
            $data = json_decode($raw, true, 32, \JSON_THROW_ON_ERROR);
            if (!\is_array($data)) {
                throw InvalidModelOutput::because('the body is not a JSON object.');
            }
            $payload = new Payload($data);
            $choices = $payload->objects('choices');
            $usage = $payload->object('usage');

            return new CompletionResult(
                ($choices[0] ?? throw InvalidModelOutput::because('there are no choices.'))->object('message')->string('content'),
                $payload->string('model'),
                $usage->int('prompt_tokens'),
                $usage->int('completion_tokens'),
            );
        } catch (\JsonException|InvalidPayload $e) {
            throw InvalidModelOutput::because($e->getMessage());
        }
    }
}
