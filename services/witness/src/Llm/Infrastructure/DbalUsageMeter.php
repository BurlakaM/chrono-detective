<?php

declare(strict_types=1);

namespace App\Llm\Infrastructure;

use App\Llm\Domain\UsageMeter;
use App\Llm\Domain\UsageRow;
use App\Shared\Domain\Payload;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Монотонні лічильники в базі: переживають перезапуск, як цього чекає Prometheus. */
#[AsAlias(UsageMeter::class)]
final readonly class DbalUsageMeter implements UsageMeter
{
    public function __construct(private Connection $connection)
    {
    }

    public function record(string $tier, string $model, bool $succeeded, int $inputTokens, int $outputTokens, int $milliseconds): void
    {
        // Окреме з'єднання не потрібне: метрика не має відкочуватися разом із запитом, але й падати через неї не варто.
        try {
            $this->connection->executeStatement(
                'INSERT INTO llm_usage (tier, model, outcome, calls, input_tokens, output_tokens, duration_ms)
                 VALUES (:tier, :model, :outcome, 1, :input, :output, :ms)
                 ON CONFLICT (tier, model, outcome) DO UPDATE SET
                    calls = llm_usage.calls + 1,
                    input_tokens = llm_usage.input_tokens + EXCLUDED.input_tokens,
                    output_tokens = llm_usage.output_tokens + EXCLUDED.output_tokens,
                    duration_ms = llm_usage.duration_ms + EXCLUDED.duration_ms',
                ['tier' => $tier, 'model' => $model, 'outcome' => $succeeded ? 'ok' : 'failed', 'input' => $inputTokens, 'output' => $outputTokens, 'ms' => $milliseconds],
            );
        } catch (\Throwable) {
            // Лічильник найкращих зусиль: відповідь свідка важливіша.
        }
    }

    public function snapshot(): array
    {
        $rows = $this->connection->fetchAllAssociative('SELECT * FROM llm_usage ORDER BY tier, model, outcome');

        return array_map(static function (array $row): UsageRow {
            $data = new Payload($row);

            return new UsageRow(
                $data->string('tier'),
                $data->string('model'),
                $data->string('outcome'),
                $data->int('calls'),
                $data->int('input_tokens'),
                $data->int('output_tokens'),
                $data->int('duration_ms'),
            );
        }, $rows);
    }
}
