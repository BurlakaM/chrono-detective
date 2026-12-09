<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Investigation\Application\Messaging\RebuildCaseFiles;
use App\Shared\Application\Messaging\IntegrationMessage;
use App\Tests\Support\FakeCaseUpdates;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\MessageBusInterface;

final class CasePlaythroughTest extends WebTestCase
{
    private KernelBrowser $client;
    private Connection $connection;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $connection = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $connection);
        $this->connection = $connection;

        self::assertStringEndsWith('_test', (string) $connection->getDatabase());
        $connection->executeStatement('TRUNCATE players, investigations, inspections, case_files, case_observations, outbox, inbox');
    }

    public function test_a_case_can_be_played_from_request_to_verdict(): void
    {
        $token = $this->register();
        $case = $this->call('POST', '/api/v1/cases', $token);
        self::assertResponseStatusCodeSame(202);
        self::assertSame('preparing', $case['status']);
        self::assertIsString($case['id']);
        $url = '/api/v1/cases/'.$case['id'];
        self::assertSame(1, $this->scalar("SELECT count(*) FROM outbox WHERE type = 'game.case_requested.v1'"));

        $this->call('POST', $url.'/inspections', $token, ['locationId' => 'library', 'hour' => '17:00']);
        self::assertResponseStatusCodeSame(409);

        // Повторна доставка не дублює дані.
        $this->deliverRecord($case['id']);
        $observations = $this->scalar('SELECT count(*) FROM case_observations');
        $this->deliverRecord($case['id']);
        self::assertSame($observations, $this->scalar('SELECT count(*) FROM case_observations'));
        self::assertGreaterThan(0, $observations);

        $subscription = $this->call('POST', $url.'/subscription', $token);
        self::assertResponseIsSuccessful();
        self::assertSame('/cases/'.$case['id'], $subscription['topic']);
        self::assertContains($case['id'], FakeCaseUpdates::$opened);

        $open = $this->call('GET', $url, $token);
        self::assertSame('open', $open['status']);

        $evidence = $this->call('POST', $url.'/inspections', $token, ['locationId' => 'library', 'hour' => '17:00']);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('латунною биркою', json_encode($evidence, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE));
        $this->call('POST', $url.'/inspections', $token, ['locationId' => 'library', 'hour' => '17:00']);
        self::assertSame(14, $this->call('GET', $url, $token)['inspectionsLeft']);

        $this->call('POST', $url.'/inspections', $token, ['locationId' => 'library', 'hour' => '17:15']);
        self::assertResponseStatusCodeSame(422);
        $this->call('POST', $url.'/accusation', $token, ['personId' => 'matvii']);
        self::assertResponseStatusCodeSame(422);

        $asked = $this->call('POST', $url.'/witnesses/olena/questions', $token, ['question' => 'Де ти була ввечері?']);
        self::assertResponseIsSuccessful();
        self::assertSame('olena', $asked['personId']);
        self::assertNotEmpty($asked['revealedFacts']);
        $this->call('POST', $url.'/witnesses/matvii/questions', $token, ['question' => 'Привіт?']);
        self::assertResponseStatusCodeSame(422);
        $this->call('POST', $url.'/witnesses/olena/questions', $token, ['question' => '']);
        self::assertResponseStatusCodeSame(422);

        self::assertSame('solved', $this->call('POST', $url.'/accusation', $token, ['personId' => 'ivanna'])['status']);
        $this->call('POST', $url.'/accusation', $token, ['personId' => 'taras']);
        self::assertResponseStatusCodeSame(409);

        $rebuild = self::getContainer()->get(RebuildCaseFiles::class);
        self::assertInstanceOf(RebuildCaseFiles::class, $rebuild);
        self::assertSame(1, $rebuild());
        self::assertSame($observations, $this->scalar('SELECT count(*) FROM case_observations'));
    }

    public function test_nobody_can_be_questioned_before_the_case_file_arrives(): void
    {
        $token = $this->register();
        $case = $this->call('POST', '/api/v1/cases', $token);
        self::assertIsString($case['id']);

        $this->call('POST', '/api/v1/cases/'.$case['id'].'/witnesses/olena/questions', $token, ['question' => 'Привіт?']);

        self::assertResponseStatusCodeSame(409);
    }

    public function test_another_players_case_does_not_exist(): void
    {
        $case = $this->call('POST', '/api/v1/cases', $this->register());
        self::assertIsString($case['id']);

        $this->call('GET', '/api/v1/cases/'.$case['id'], $this->register());

        self::assertResponseStatusCodeSame(404);
    }

    public function test_nobody_can_subscribe_to_another_players_case(): void
    {
        $case = $this->call('POST', '/api/v1/cases', $this->register());
        self::assertIsString($case['id']);

        $this->call('POST', '/api/v1/cases/'.$case['id'].'/subscription', $this->register());

        self::assertResponseStatusCodeSame(404);
    }

    public function test_api_requires_a_known_token(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/cases');
        self::assertResponseStatusCodeSame(401);

        $this->call('POST', '/api/v1/cases', 'wrong');
        self::assertResponseStatusCodeSame(401);
    }

    private function register(): string
    {
        $this->client->jsonRequest('POST', '/api/v1/players');
        self::assertResponseStatusCodeSame(201);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($data);
        self::assertIsString($data['token']);

        return $data['token'];
    }

    /**
     * @param array<string, string> $body
     *
     * @return array<mixed>
     */
    private function call(string $method, string $url, string $token, array $body = []): array
    {
        $this->client->jsonRequest($method, $url, $body, ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($data) ? $data : [];
    }

    private function deliverRecord(string $caseId): void
    {
        $payload = json_decode((string) file_get_contents('/contracts/world.case_recorded.v1.json'), true);
        self::assertIsArray($payload);
        $bus = self::getContainer()->get('event.bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $bus->dispatch(new IntegrationMessage('0199a000-0000-7000-8000-00000000000b', 'world.case_recorded.v1', 'cell-a', $caseId, $payload));
    }

    private function scalar(string $sql): int
    {
        $count = $this->connection->fetchOne($sql);
        self::assertIsInt($count);

        return $count;
    }
}
