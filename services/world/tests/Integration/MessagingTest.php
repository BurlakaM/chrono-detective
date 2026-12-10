<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Shared\Application\Messaging\IntegrationMessage;
use App\Shared\Infrastructure\Messaging\IntegrationSerializer;
use App\Shared\Infrastructure\Messaging\OutboxRelay;
use Doctrine\DBAL\Connection;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final class MessagingTest extends WebTestCase
{
    private const string CASE_ID = '0199a000-0000-7000-8000-000000000003';

    private Connection $connection;
    private \Symfony\Bundle\FrameworkBundle\KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $connection = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $connection);
        $this->connection = $connection;

        self::assertStringEndsWith('_test', (string) $connection->getDatabase());
        $connection->executeStatement('TRUNCATE events, outbox, inbox, branches');
    }

    public function test_redelivered_request_creates_one_case_and_one_record(): void
    {
        $this->consumeCaseRequest();
        $events = $this->scalar('SELECT count(*) FROM events');
        $this->consumeCaseRequest();

        self::assertSame($events, $this->scalar('SELECT count(*) FROM events'));
        self::assertSame(2, $this->scalar('SELECT count(*) FROM outbox'));
    }

    public function test_record_matches_the_contract_and_hides_the_solution(): void
    {
        $this->consumeCaseRequest();
        $json = $this->connection->fetchOne("SELECT payload FROM outbox WHERE type = 'world.case_recorded.v1'");
        self::assertIsString($json);

        self::assertEquals($this->contract('world.case_recorded.v1'), json_decode($json, true));
        self::assertStringNotContainsStringIgnoringCase('culprit', $json);

        $record = $this->contract('world.case_recorded.v1');
        self::assertIsArray($record['observations']);
        foreach ($record['observations'] as $observation) {
            self::assertIsArray($observation);
            self::assertFalse($observation['locationId'] === 'workshop' && $observation['time'] >= '21:15');
        }
    }

    public function test_witness_knowledge_matches_the_contract_and_never_names_the_culprit(): void
    {
        $this->consumeCaseRequest();
        $json = $this->connection->fetchOne("SELECT payload FROM outbox WHERE type = 'world.witness_knowledge.v1'");
        self::assertIsString($json);

        self::assertEquals($this->contract('world.witness_knowledge.v1'), json_decode($json, true));
        self::assertStringNotContainsStringIgnoringCase('culprit', $json);
    }

    public function test_intervention_creates_a_branch_and_records_it_without_touching_the_main_history(): void
    {
        $this->consumeCaseRequest();
        $mainEvents = $this->scalar("SELECT count(*) FROM events WHERE stream_id = 'case-".self::CASE_ID."'");

        $this->consumeIntervention();
        $this->consumeIntervention();

        self::assertSame($mainEvents, $this->scalar("SELECT count(*) FROM events WHERE stream_id = 'case-".self::CASE_ID."'"));
        self::assertSame(1, $this->scalar('SELECT count(*) FROM branches'));
        self::assertSame(3, $this->scalar('SELECT count(*) FROM outbox'));
        $json = $this->connection->fetchOne("SELECT payload FROM outbox WHERE type = 'world.branch_recorded.v1'");
        self::assertIsString($json);
        self::assertEquals($this->contract('world.branch_recorded.v1'), json_decode($json, true));
        self::assertStringNotContainsStringIgnoringCase('culprit', $json);
        self::assertStringNotContainsString('crimeCommitted', $json);
    }

    public function test_messages_born_from_a_request_keep_its_trace(): void
    {
        $trace = '4bf92f3577b34da6a3ce929d0e0e4736';
        $bus = self::getContainer()->get('event.bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $bus->dispatch(new IntegrationMessage(
            '0199a000-0000-7000-8000-00000000000a',
            'game.case_requested.v1',
            'cell-a',
            self::CASE_ID,
            $this->contract('game.case_requested.v1'),
            $trace,
        ));

        self::assertSame(2, $this->scalar("SELECT count(*) FROM outbox WHERE trace_id = '".$trace."'"));

        $transport = new InMemoryTransport();
        (new OutboxRelay($this->connection, $transport, new NullLogger()))->relayBatch();
        $sent = $transport->getSent()[0]->getMessage();
        self::assertInstanceOf(IntegrationMessage::class, $sent);
        self::assertSame($trace, $sent->traceId);

        $serializer = new IntegrationSerializer();
        $decoded = $serializer->decode($serializer->encode(new Envelope($sent)))->getMessage();
        self::assertEquals($sent, $decoded);
    }

    public function test_relay_marks_a_message_only_after_it_was_sent(): void
    {
        $this->consumeCaseRequest();

        $broken = new class implements SenderInterface {
            public function send(Envelope $envelope): Envelope
            {
                throw new \RuntimeException('Broker is down.');
            }
        };
        self::assertSame(0, (new OutboxRelay($this->connection, $broken, new NullLogger()))->relayBatch());
        // After the first error leave the rest alone, to keep the order.
        self::assertSame(2, $this->scalar('SELECT count(*) FROM outbox WHERE published_at IS NULL'));
        self::assertSame(1, $this->scalar('SELECT sum(attempts) FROM outbox'));

        $transport = new InMemoryTransport();
        self::assertSame(2, (new OutboxRelay($this->connection, $transport, new NullLogger()))->relayBatch());
        self::assertCount(2, $transport->getSent());
        self::assertSame(0, $this->scalar('SELECT count(*) FROM outbox WHERE published_at IS NULL'));
    }

    public function test_serializer_keeps_the_message_and_the_retry_count(): void
    {
        $serializer = new IntegrationSerializer();
        $message = new IntegrationMessage(self::CASE_ID, 'game.case_requested.v1', 'cell-a', self::CASE_ID, ['seed' => 1]);

        $decoded = $serializer->decode($serializer->encode(new Envelope($message, [new RedeliveryStamp(2)])));

        self::assertEquals($message, $decoded->getMessage());
        self::assertSame(2, RedeliveryStamp::getRetryCountFromEnvelope($decoded));
    }

    public function test_accusation_is_checked_against_the_truth(): void
    {
        $this->consumeCaseRequest();
        $url = '/internal/cases/'.self::CASE_ID.'/accusation';

        $this->client->jsonRequest('POST', $url, ['personId' => 'ivanna']);
        self::assertSame('{"correct":true}', $this->client->getResponse()->getContent());

        $this->client->jsonRequest('POST', $url, ['personId' => 'taras']);
        self::assertSame('{"correct":false}', $this->client->getResponse()->getContent());

        $this->client->jsonRequest('POST', '/internal/cases/0199a000-0000-7000-8000-0000000000ff/accusation', ['personId' => 'taras']);
        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    private function consumeIntervention(): void
    {
        $bus = self::getContainer()->get('event.bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $bus->dispatch(new IntegrationMessage(
            '0199a000-0000-7000-8000-00000000000b',
            'game.intervention_requested.v1',
            'cell-a',
            self::CASE_ID,
            $this->contract('game.intervention_requested.v1'),
        ));
    }

    private function consumeCaseRequest(): void
    {
        $bus = self::getContainer()->get('event.bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $bus->dispatch(new IntegrationMessage(
            '0199a000-0000-7000-8000-00000000000a',
            'game.case_requested.v1',
            'cell-a',
            self::CASE_ID,
            $this->contract('game.case_requested.v1'),
        ));
    }

    /** @return array<mixed> */
    private function contract(string $type): array
    {
        $data = json_decode((string) file_get_contents('/contracts/'.$type.'.json'), true);
        self::assertIsArray($data);

        return $data;
    }

    private function scalar(string $sql): int
    {
        $count = $this->connection->fetchOne($sql);
        self::assertIsInt($count);

        return $count;
    }
}
