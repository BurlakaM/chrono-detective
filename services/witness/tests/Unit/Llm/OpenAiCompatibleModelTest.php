<?php

declare(strict_types=1);

namespace App\Tests\Unit\Llm;

use App\Llm\Domain\InvalidModelOutput;
use App\Llm\Domain\LanguageModel;
use App\Llm\Domain\LanguageModelUnavailable;
use App\Llm\Infrastructure\OpenAiCompatibleModel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenAiCompatibleModelTest extends TestCase
{
    use LanguageModelContract;

    private string $sentBody = '';
    private string $sentAuthorization = '';

    protected function model(): LanguageModel
    {
        return $this->modelAnswering(fn (string $method, string $url, array $options): MockResponse => $this->ok(
            str_contains($this->bodyOf($options), 'response_format')
                ? '{"reply":"I saw Taras.","mood":"calm","revealedFactIds":["olena-1"]}'
                : 'Fine.',
        ));
    }

    public function test_it_sends_a_strict_schema_and_the_tier_model(): void
    {
        $this->modelAnswering(function (string $method, string $url, array $options): MockResponse {
            $this->sentBody = $this->bodyOf($options);
            $this->sentAuthorization = $this->authorizationOf($options);
            self::assertSame('https://llm.test/v1/chat/completions', $url);

            return $this->ok('{"reply":"yes","mood":"calm","revealedFactIds":[]}');
        })->complete($this->request(self::schema()));

        self::assertSame('fast-model', $this->sent('model'));
        self::assertSame(300, $this->sent('max_completion_tokens'));
        self::assertSame('low', $this->sent('reasoning_effort'));
        self::assertSame('json_schema', $this->sent('response_format', 'type'));
        self::assertTrue($this->sent('response_format', 'json_schema', 'strict'));
        self::assertSame('system', $this->sent('messages', 0, 'role'));
        self::assertSame('user', $this->sent('messages', 1, 'role'));
        self::assertSame('Authorization: Bearer secret-key', $this->sentAuthorization);
    }

    public function test_json_object_mode_puts_the_schema_into_the_prompt(): void
    {
        $this->modelAnswering(function (string $method, string $url, array $options): MockResponse {
            $this->sentBody = $this->bodyOf($options);

            return $this->ok('{}');
        }, OpenAiCompatibleModel::JSON_OBJECT)->complete($this->request(self::schema()));

        self::assertSame('json_object', $this->sent('response_format', 'type'));
        self::assertStringContainsString('revealedFactIds', is_string($prompt = $this->sent('messages', 0, 'content')) ? $prompt : '');
    }

    public function test_rate_limit_carries_retry_after(): void
    {
        $model = $this->modelAnswering(static fn (): MockResponse => new MockResponse('', ['http_code' => 429, 'response_headers' => ['retry-after: 7']]));

        try {
            $model->complete($this->request(null));
            self::fail('Expected the rate limit to surface.');
        } catch (LanguageModelUnavailable $e) {
            self::assertSame(7, $e->retryAfterSeconds);
        }
    }

    public function test_server_error_is_unavailable(): void
    {
        $this->expectException(LanguageModelUnavailable::class);

        $this->modelAnswering(static fn (): MockResponse => new MockResponse('oops', ['http_code' => 503]))->complete($this->request(null));
    }

    public function test_rejected_request_is_not_retried(): void
    {
        $this->expectException(InvalidModelOutput::class);

        $this->modelAnswering(static fn (): MockResponse => new MockResponse('{}', ['http_code' => 401]))->complete($this->request(null));
    }

    public function test_malformed_body_is_invalid_output(): void
    {
        $this->expectException(InvalidModelOutput::class);

        $this->modelAnswering(static fn (): MockResponse => new MockResponse('{"choices":[]}'))->complete($this->request(null));
    }

    /** @param array<mixed> $options */
    private function bodyOf(array $options): string
    {
        $body = $options['body'] ?? '';

        return \is_string($body) ? $body : '';
    }

    /** @param array<mixed> $options */
    private function authorizationOf(array $options): string
    {
        $headers = $options['normalized_headers'] ?? [];

        return \is_array($headers) && \is_array($headers['authorization'] ?? null) ? implode(',', array_filter($headers['authorization'], \is_string(...))) : '';
    }

    /** A value from the sent JSON, found by a path of keys. */
    private function sent(string|int ...$path): mixed
    {
        $value = json_decode($this->sentBody, true, 16, \JSON_THROW_ON_ERROR);
        foreach ($path as $key) {
            self::assertIsArray($value);
            $value = $value[$key] ?? null;
        }

        return $value;
    }

    private function modelAnswering(callable $responder, string $mode = OpenAiCompatibleModel::STRICT): OpenAiCompatibleModel
    {
        return new OpenAiCompatibleModel(new MockHttpClient($responder(...)), 'https://llm.test/v1/', 'secret-key', 'fast-model', 'smart-model', $mode, 'low');
    }

    private function ok(string $content): MockResponse
    {
        return new MockResponse(json_encode([
            'model' => 'fast-model',
            'choices' => [['message' => ['role' => 'assistant', 'content' => $content]]],
            'usage' => ['prompt_tokens' => 120, 'completion_tokens' => 30],
        ], \JSON_THROW_ON_ERROR));
    }
}
