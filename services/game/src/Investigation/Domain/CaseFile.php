<?php

declare(strict_types=1);

namespace App\Investigation\Domain;

/** What the player knows from the start of the investigation. */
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
        // Hours look like "HH:00", so comparing the strings matches comparing the times.
        if (preg_match('/^\d{2}:00$/', $hour) !== 1 || $hour < $this->start || $hour >= $this->end) {
            throw UnknownSubject::hour($hour);
        }
    }

    /** Anyone but the victim can be led anywhere, on a quarter hour between the start and the crime. */
    public function assertCanIntervene(string $personId, string $locationId, string $time): void
    {
        $this->assertCanAccuse($personId);
        if (!\in_array($locationId, array_column($this->locations, 'id'), true)) {
            throw UnknownSubject::location($locationId);
        }
        if (preg_match('/^\d{2}:(00|15|30|45)$/', $time) !== 1 || $time <= $this->start || $time > $this->crimeTime) {
            throw UnknownSubject::moment($time);
        }
    }

    /** Anyone in the case except the victim can be questioned. */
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
