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
        $connection->executeStatement('TRUNCATE players, investigations, inspections, branches, case_files, case_observations, outbox, inbox');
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

        // Redelivery does not duplicate data.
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
        self::assertStringContainsString('brass tag', json_encode($evidence, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE));
        $this->call('POST', $url.'/inspections', $token, ['locationId' => 'library', 'hour' => '17:00']);
        self::assertSame(14, $this->call('GET', $url, $token)['inspectionsLeft']);

        $this->call('POST', $url.'/inspections', $token, ['locationId' => 'library', 'hour' => '17:15']);
        self::assertResponseStatusCodeSame(422);
        $this->call('POST', $url.'/accusation', $token, ['personId' => 'matvii']);
        self::assertResponseStatusCodeSame(422);

        $asked = $this->call('POST', $url.'/witnesses/olena/questions', $token, ['question' => 'Where were you in the evening?']);
        self::assertResponseIsSuccessful();
        self::assertSame('olena', $asked['personId']);
        self::assertNotEmpty($asked['revealedFacts']);
        $this->call('POST', $url.'/witnesses/matvii/questions', $token, ['question' => 'Hello?']);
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

    public function test_an_intervention_opens_a_branch_that_can_be_inspected_next_to_the_main_timeline(): void
    {
        $token = $this->register();
        $case = $this->call('POST', '/api/v1/cases', $token);
        self::assertIsString($case['id']);
        $url = '/api/v1/cases/'.$case['id'];
        $this->deliverRecord($case['id']);
        $intervention = ['personId' => 'ivanna', 'locationId' => 'library', 'time' => '21:15'];

        $branches = $this->call('POST', $url.'/branches', $token, $intervention);
        self::assertResponseStatusCodeSame(202);
        $branch = $this->rows($branches, 'branches')[0];
        $branchId = $branch['id'];
        self::assertIsString($branchId);
        self::assertFalse($branch['ready']);
        self::assertSame(1, $branches['branchesLeft']);
        $outboxPayload = $this->connection->fetchOne("SELECT payload FROM outbox WHERE type = 'game.intervention_requested.v1'");
        self::assertIsString($outboxPayload);
        $request = json_decode($outboxPayload, true);
        self::assertEquals([...$intervention, 'branchId' => $branchId], $request);

        // Until world has played the branch there is nothing to inspect.
        $branchUrl = $url.'/branches/'.$branchId;
        $this->call('POST', $branchUrl.'/inspections', $token, ['locationId' => 'workshop', 'hour' => '21:00']);
        self::assertResponseStatusCodeSame(422);

        $this->deliverBranch($case['id'], $branchId);
        $this->deliverBranch($case['id'], $branchId);
        self::assertSame(1, $this->scalar("SELECT count(*) FROM case_observations WHERE case_id = '".$branchId."' AND person_id = 'matvii' AND time = '21:15'"));
        self::assertContains($branchId, FakeCaseUpdates::$branchesReady);
        $ready = $this->call('GET', $url.'/branches', $token);
        self::assertTrue($this->rows($ready, 'branches')[0]['ready']);

        // The same hour in the main timeline: the crime scene is dark, while in the branch the victim is alive.
        $main = $this->call('POST', $url.'/inspections', $token, ['locationId' => 'workshop', 'hour' => '21:00']);
        self::assertSame([], $main['observations']);
        $alternative = $this->call('POST', $branchUrl.'/inspections', $token, ['locationId' => 'workshop', 'hour' => '21:00']);
        self::assertResponseIsSuccessful();
        self::assertSame('matvii', $this->rows($alternative, 'observations')[0]['personId']);
        self::assertSame(13, $this->call('GET', $url, $token)['inspectionsLeft']);
        self::assertSame($alternative, $this->call('GET', $branchUrl.'/evidence', $token));

        // The main timeline has not changed.
        self::assertSame([], $this->call('GET', $url.'/evidence', $token)['observations']);

        $this->call('POST', $url.'/branches', $token, ['personId' => 'olena', 'locationId' => 'square', 'time' => '20:00']);
        self::assertResponseStatusCodeSame(202);
        $this->call('POST', $url.'/branches', $token, ['personId' => 'taras', 'locationId' => 'square', 'time' => '20:00']);
        self::assertResponseStatusCodeSame(409);

        $this->call('GET', $url.'/branches', $this->register());
        self::assertResponseStatusCodeSame(404);
    }

    public function test_interventions_must_make_sense(): void
    {
        $token = $this->register();
        $case = $this->call('POST', '/api/v1/cases', $token);
        self::assertIsString($case['id']);
        $url = '/api/v1/cases/'.$case['id'].'/branches';

        $this->call('POST', $url, $token, ['personId' => 'olena', 'locationId' => 'square', 'time' => '20:00']);
        self::assertResponseStatusCodeSame(409);

        $this->deliverRecord($case['id']);
        foreach ([
            ['personId' => 'matvii', 'locationId' => 'square', 'time' => '20:00'],
            ['personId' => 'olena', 'locationId' => 'moon', 'time' => '20:00'],
            ['personId' => 'olena', 'locationId' => 'square', 'time' => '21:30'],
            ['personId' => 'olena', 'locationId' => 'square', 'time' => '20:10'],
            ['personId' => 'olena', 'locationId' => 'square', 'time' => '08:00'],
        ] as $body) {
            $this->call('POST', $url, $token, $body);
            self::assertResponseStatusCodeSame(422, json_encode($body, \JSON_THROW_ON_ERROR));
        }
        self::assertSame(0, $this->scalar('SELECT count(*) FROM branches'));
    }

    public function test_the_trace_of_a_request_reaches_the_outbox_and_the_response(): void
    {
        $token = $this->register();
        $trace = '4bf92f3577b34da6a3ce929d0e0e4736';

        $this->client->jsonRequest('POST', '/api/v1/cases', [], ['HTTP_AUTHORIZATION' => 'Bearer '.$token, 'HTTP_TRACEPARENT' => '00-'.$trace.'-00f067aa0ba902b7-01']);
        self::assertResponseHeaderSame('X-Trace-Id', $trace);

        $stored = $this->connection->fetchOne("SELECT trace_id FROM outbox WHERE type = 'game.case_requested.v1'");
        self::assertIsString($stored);
        self::assertSame($trace, $stored);

        $this->call('POST', '/api/v1/cases', $token);
        $own = $this->client->getResponse()->headers->get('X-Trace-Id');
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (string) $own);
        self::assertNotSame($trace, $own);
    }

    public function test_nobody_can_be_questioned_before_the_case_file_arrives(): void
    {
        $token = $this->register();
        $case = $this->call('POST', '/api/v1/cases', $token);
        self::assertIsString($case['id']);

        $this->call('POST', '/api/v1/cases/'.$case['id'].'/witnesses/olena/questions', $token, ['question' => 'Hello?']);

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
        self::assertMatchesRegularExpression('/^cell-a\.[0-9a-f]{64}$/', $data['token']);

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

    /**
     * @param array<mixed> $data
     *
     * @return list<array<mixed>>
     */
    private function rows(array $data, string $key): array
    {
        $rows = $data[$key] ?? null;
        self::assertIsArray($rows);
        $list = [];
        foreach ($rows as $row) {
            self::assertIsArray($row);
            $list[] = $row;
        }

        return $list;
    }

    private function deliverBranch(string $caseId, string $branchId): void
    {
        $payload = json_decode((string) file_get_contents('/contracts/world.branch_recorded.v1.json'), true);
        self::assertIsArray($payload);
        $payload['branchId'] = $branchId;
        $bus = self::getContainer()->get('event.bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $bus->dispatch(new IntegrationMessage('0199a000-0000-7000-8000-00000000000c', 'world.branch_recorded.v1', 'cell-a', $caseId, $payload));
    }

    private function scalar(string $sql): int
    {
        $count = $this->connection->fetchOne($sql);
        self::assertIsInt($count);

        return $count;
    }
}
