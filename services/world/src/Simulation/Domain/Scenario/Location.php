<?php

declare(strict_types=1);

namespace App\Simulation\Domain\Scenario;

use App\Shared\Domain\Payload;

final readonly class Location
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self($payload->string('id'), $payload->string('name'));
    }

    /** @return array<string, string> */
    public function toPayload(): array
    {
        return ['id' => $this->id, 'name' => $this->name];
    }
}
