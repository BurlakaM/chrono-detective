<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Interrogation\Application\Interrogate\InterrogateCommand;
use App\Interrogation\Application\Interrogate\Testimony;
use App\Shared\Application\Messaging\IntegrationMessage;
use App\Shared\Domain\Payload;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

final class InterrogationTest extends WebTestCase
{
    private const string CASE_ID = '0199a000-0000-7000-8000-000000000005';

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
        $connection->executeStatement('TRUNCATE witness_files, statements, inbox');
    }

    public function test_knowledge_matching_the_contract_becomes_witness_files_once(): void
    {
        $this->deliverKnowledge();
        self::assertSame(4, $this->scalar('SELECT count(*) FROM witness_files'));
        $this->deliverKnowledge();

        self::assertSame(4, $this->scalar('SELECT count(*) FROM witness_files'));
        self::assertSame(1, $this->scalar('SELECT count(*) FROM inbox'));
    }

    public function test_other_world_messages_on_the_shared_queue_are_ignored(): void
    {
        $bus = self::getContainer()->get('event.bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);

        foreach (['world.case_recorded.v1', 'world.branch_recorded.v1'] as $type) {
            $bus->dispatch(new IntegrationMessage('0199a000-0000-7000-8000-0000000000ab', $type, 'cell-a', self::CASE_ID, []));
        }

        self::assertSame(0, $this->scalar('SELECT count(*) FROM inbox'));
    }

    public function test_a_witness_tells_what_he_knows_and_the_answer_is_stored(): void
    {
        $this->deliverKnowledge();
        $witness = $this->firstWitness();

        $testimony = $this->ask($witness['personId'], 'Tell me, whom did you see?');

        self::assertFalse($testimony->degraded);
        self::assertSame(1, $this->scalar('SELECT count(*) FROM statements'));
        foreach ($testimony->revealedFacts as $fact) {
            self::assertContains($fact['id'], $witness['factIds']);
            self::assertNotSame('', $fact['summary']);
        }
    }

    public function test_the_second_question_gets_the_first_one_as_history(): void
    {
        $this->deliverKnowledge();
        $personId = $this->firstWitness()['personId'];

        $this->ask($personId, 'Hello, tell me about your evening');
        $this->ask($personId, 'And what happened next?');

        self::assertSame(2, $this->scalar('SELECT count(*) FROM statements'));
    }

    public function test_http_endpoint_answers_and_rejects_bad_input(): void
    {
        $this->deliverKnowledge();
        $url = '/internal/cases/'.self::CASE_ID.'/witnesses/'.$this->firstWitness()['personId'].'/questions';

        $this->client->jsonRequest('POST', $url, ['question' => 'What did you do in the evening?']);
        self::assertResponseIsSuccessful();
        self::assertJson((string) $this->client->getResponse()->getContent());

        $this->client->jsonRequest('POST', $url, ['question' => '']);
        self::assertResponseStatusCodeSame(422);

        $this->client->jsonRequest('POST', '/internal/cases/'.self::CASE_ID.'/witnesses/nobody/questions', ['question' => 'Hello?']);
        self::assertResponseStatusCodeSame(404);
        self::assertStringContainsString('problem+json', (string) $this->client->getResponse()->headers->get('Content-Type'));
    }

    private function ask(string $personId, string $question): Testimony
    {
        $bus = self::getContainer()->get('command.bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $result = $bus->dispatch(new InterrogateCommand(self::CASE_ID, $personId, $question))->last(HandledStamp::class)?->getResult();
        self::assertInstanceOf(Testimony::class, $result);

        return $result;
    }

    private function deliverKnowledge(): void
    {
        $bus = self::getContainer()->get('event.bus');
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $bus->dispatch(new IntegrationMessage('0199a000-0000-7000-8000-0000000000aa', 'world.witness_knowledge.v1', 'cell-a', self::CASE_ID, $this->contract()));
    }

    /** @return array{personId: string, factIds: list<string>} */
    private function firstWitness(): array
    {
        $first = (new Payload($this->contract()))->objects('witnesses')[0];

        return ['personId' => $first->string('personId'), 'factIds' => array_map(static fn (Payload $f): string => $f->string('id'), $first->objects('facts'))];
    }

    /** @return array<mixed> */
    private function contract(): array
    {
        $data = json_decode((string) file_get_contents(\dirname(__DIR__, 3).'/contracts/world.witness_knowledge.v1.json'), true, 16, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    private function scalar(string $sql): int
    {
        $value = $this->connection->fetchOne($sql);
        self::assertIsNumeric($value);

        return (int) $value;
    }
}
