<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

use App\Shared\Domain\Payload;

/** Один факт, який персонаж пам'ятає. Текст уже зібраний зі знань світу. */
final readonly class Fact
{
    public function __construct(
        public string $id,
        public string $time,
        public string $locationId,
        public string $text,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self($payload->string('id'), $payload->string('time'), $payload->string('locationId'), $payload->string('text'));
    }

    /** @return array<string, string> */
    public function toPayload(): array
    {
        return ['id' => $this->id, 'time' => $this->time, 'locationId' => $this->locationId, 'text' => $this->text];
    }
}
