<?php

declare(strict_types=1);

namespace App\Tests\Unit\Llm;

use App\Llm\Domain\LanguageModel;
use App\Llm\Infrastructure\FakeLanguageModel;
use PHPUnit\Framework\TestCase;

final class FakeLanguageModelTest extends TestCase
{
    use LanguageModelContract;

    protected function model(): LanguageModel
    {
        return new FakeLanguageModel();
    }

    public function test_it_reveals_only_facts_the_question_is_about(): void
    {
        $result = $this->model()->complete($this->request(self::schema()));

        $data = json_decode($result->content, true, 8, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertSame(['olena-1'], $data['revealedFactIds']);
    }
}
