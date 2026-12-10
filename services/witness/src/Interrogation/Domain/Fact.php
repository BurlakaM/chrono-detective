<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

use App\Shared\Domain\Payload;

/** One fact a character remembers. The prompt text and the short summary for the player come from world knowledge. */
final readonly class Fact
{
    public function __construct(
        public string $id,
        public string $time,
        public string $locationId,
        public string $text,
        public string $summary,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        $text = $payload->string('text');

        return new self($payload->string('id'), $payload->string('time'), $payload->string('locationId'), $text, $payload->optionalString('summary') ?? $text);
    }

    /** @return array<string, string> */
    public function toPayload(): array
    {
        return ['id' => $this->id, 'time' => $this->time, 'locationId' => $this->locationId, 'text' => $this->text, 'summary' => $this->summary];
    }
}
