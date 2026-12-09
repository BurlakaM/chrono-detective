<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** Відомості, які гравець знає від початку розслідування. */
final readonly class CaseFile
{
    /**
     * @param list<array{id: string, name: string}> $locations
     * @param list<array{id: string, name: string}> $people
     */
    public function __construct(
        public string $title,
        public string $start,
        public string $end,
        public array $locations,
        public array $people,
        public string $victimId,
        public string $crimeLocationId,
        public string $crimeTime,
        public ?string $trace,
    ) {
    }

    public function assertCanInspect(string $locationId, string $hour): void
    {
        if (!\in_array($locationId, array_column($this->locations, 'id'), true)) {
            throw UnknownSubject::location($locationId);
        }
        // Години мають вигляд "HH:00", тому порівняння рядків збігається з порівнянням часу.
        if (preg_match('/^\d{2}:00$/', $hour) !== 1 || $hour < $this->start || $hour >= $this->end) {
            throw UnknownSubject::hour($hour);
        }
    }

    /** Допитати можна будь-кого зі справи, крім жертви. */
    public function assertCanQuestion(string $personId): void
    {
        $this->assertCanAccuse($personId);
    }

    public function assertCanAccuse(string $personId): void
    {
        if ($personId === $this->victimId || !\in_array($personId, array_column($this->people, 'id'), true)) {
            throw UnknownSubject::suspect($personId);
        }
    }
}
