<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/** Workers are started by command name, so check that it is really registered. */
final class ConsoleCommandsTest extends KernelTestCase
{
    public function test_outbox_relay_command_runs(): void
    {
        $application = new Application(self::bootKernel());

        $tester = new CommandTester($application->find('chrono:outbox:relay'));
        $tester->execute(['--once' => true]);

        $tester->assertCommandIsSuccessful();
    }
}
