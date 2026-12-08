<?php

declare(strict_types=1);

namespace App\Simulation\Infrastructure;

use App\Shared\Domain\Payload;
use App\Simulation\Domain\Exception\InvalidScenario;
use App\Simulation\Domain\Scenario\Scenario;
use App\Simulation\Domain\Scenario\ScenarioCatalog;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

#[AsAlias(ScenarioCatalog::class)]
final readonly class YamlScenarioCatalog implements ScenarioCatalog
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/scenarios')]
        private string $directory,
    ) {
    }

    public function get(string $scenarioId): Scenario
    {
        // Ідентифікатор приходить ззовні, тому не даємо вийти за межі каталогу.
        $path = $this->directory.'/'.$scenarioId.'.yaml';
        if (preg_match('/^[a-z0-9_-]+$/', $scenarioId) !== 1 || !is_file($path)) {
            throw InvalidScenario::unknown($scenarioId);
        }

        $data = Yaml::parseFile($path);
        if (!\is_array($data)) {
            throw InvalidScenario::because('the file must contain a mapping.');
        }

        return Scenario::fromPayload(new Payload($data));
    }
}
