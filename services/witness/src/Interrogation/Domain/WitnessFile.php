<?php

declare(strict_types=1);

namespace App\Interrogation\Domain;

use App\Shared\Domain\Payload;

/** Everything a character knows and what they are like. Nothing else goes into the prompt. */
final readonly class WitnessFile
{
    /** @param list<Fact> $facts */
    public function __construct(
        public string $personId,
        public string $name,
        public string $persona,
        public array $facts,
    ) {
    }

    public static function fromPayload(Payload $payload): self
    {
        return new self(
            $payload->string('personId'),
            $payload->string('name'),
            $payload->string('persona'),
            array_map(Fact::fromPayload(...), $payload->objects('facts')),
        );
    }

    /** @return array<string, mixed> */
    public function toPayload(): array
    {
        return [
            'personId' => $this->personId,
            'name' => $this->name,
            'persona' => $this->persona,
            'facts' => array_map(static fn (Fact $f): array => $f->toPayload(), $this->facts),
        ];
    }

    public function fact(string $id): ?Fact
    {
        return array_find($this->facts, static fn (Fact $f): bool => $f->id === $id);
    }
}
