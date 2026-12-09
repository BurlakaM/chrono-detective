<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Llm\Domain\UsageMeter;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MetricsTest extends WebTestCase
{
    public function test_usage_is_summed_per_model_and_outcome_and_exposed_for_prometheus(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get(Connection::class);
        $meter = self::getContainer()->get(UsageMeter::class);
        self::assertInstanceOf(Connection::class, $connection);
        self::assertInstanceOf(UsageMeter::class, $meter);
        self::assertStringEndsWith('_test', (string) $connection->getDatabase());
        $connection->executeStatement('TRUNCATE llm_usage');

        $meter->record('fast', 'gpt-oss-20b', true, 100, 40, 1500);
        $meter->record('fast', 'gpt-oss-20b', true, 50, 10, 500);
        $meter->record('fast', 'unknown', false, 0, 0, 3000);

        $client->request('GET', '/internal/metrics');

        self::assertResponseIsSuccessful();
        $body = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('chrono_llm_calls_total{tier="fast",model="gpt-oss-20b",outcome="ok"} 2', $body);
        self::assertStringContainsString('chrono_llm_input_tokens_total{tier="fast",model="gpt-oss-20b",outcome="ok"} 150', $body);
        self::assertStringContainsString('chrono_llm_output_tokens_total{tier="fast",model="gpt-oss-20b",outcome="ok"} 50', $body);
        self::assertStringContainsString('chrono_llm_call_duration_seconds_sum{tier="fast",model="gpt-oss-20b",outcome="ok"} 2.000', $body);
        self::assertStringContainsString('chrono_llm_calls_total{tier="fast",model="unknown",outcome="failed"} 1', $body);
    }
}
