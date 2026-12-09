<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/** Лічильник викликів моделі для дашбордів: скільки було викликів, токенів і скільки вони тривали. */
interface UsageMeter
{
    public function record(string $tier, string $model, bool $succeeded, int $inputTokens, int $outputTokens, int $milliseconds): void;

    /** @return list<UsageRow> */
    public function snapshot(): array;
}
