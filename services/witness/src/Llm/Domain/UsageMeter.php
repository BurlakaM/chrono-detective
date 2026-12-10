<?php

declare(strict_types=1);

namespace App\Llm\Domain;

/** Counts model calls for the dashboards: number of calls, tokens and duration. */
interface UsageMeter
{
    public function record(string $tier, string $model, bool $succeeded, int $inputTokens, int $outputTokens, int $milliseconds): void;

    /** @return list<UsageRow> */
    public function snapshot(): array;
}
