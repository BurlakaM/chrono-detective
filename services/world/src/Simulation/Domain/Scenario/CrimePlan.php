<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Scenario;

use App\Shared\Domain\Payload;
use App\Simulation\Domain\Exception\InvalidScenario;
use App\Simulation\Domain\GameTime;

final readonly class CrimePlan
{
    /**
     * @param non-empty-list<string> $suspects     one of them becomes the culprit, the seed decides
     * @param array<string, string>  $preparations suspectId => what the suspect does while preparing
     * @param array<string, string>  $traces       suspectId => trace left at the crime scene
     * @param array<string, Alibi>   $alibis       suspectId => what they say about the moment of the crime
     */
    private function __construct(
        public string $victimId,
        public string $locationId,
        public GameTime $at,
        public array $suspects,
        public GameTime $preparationAt,
        public array $preparations,
        public array $traces,
        public array $alibis,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        $suspects = $payload->strings('suspects');
        if ($suspects === []) {
            throw InvalidScenario::because('the crime needs at least one suspect.');
        }
        $preparation = $payload->object('preparation');

        return new self(
            $payload->string('victim'),
            $payload->string('location'),
            GameTime::fromString($payload->string('at')),
            $suspects,
            GameTime::fromString($preparation->string('at')),
            $preparation->stringMap('activities'),
            $payload->optionalStringMap('traces'),
            array_map(Alibi::fromPayload(...), $payload->optionalObjectMap('alibis')),
        );
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        return [
            'victim' => $this->victimId,
            'location' => $this->locationId,
            'at' => $this->at->toString(),
            'suspects' => $this->suspects,
            'preparation' => ['at' => $this->preparationAt->toString(), 'activities' => $this->preparations],
            'traces' => $this->traces,
            'alibis' => array_map(static fn (Alibi $a): array => $a->toPayload(), $this->alibis),
        ];
    }
}
